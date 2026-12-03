<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Finance\Actions\PostJournal;
use App\Modules\Finance\DTOs\JournalDraft;
use App\Modules\Finance\DTOs\JournalLineDraft;
use App\Modules\Finance\Queries\LedgerAccounts;
use App\Modules\Finance\Queries\TreasuryOptions;
use App\Modules\Inventory\Actions\RestockReturn;
use App\Modules\Inventory\DTOs\StockReturn;
use App\Modules\Inventory\DTOs\StockReturnLine;
use App\Modules\Sales\DTOs\RefundPayment;
use App\Modules\Sales\DTOs\SalesReturnEntry;
use App\Modules\Sales\Enums\ReturnCondition;
use App\Modules\Sales\Enums\ReturnSettlement;
use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesItem;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnItem;
use App\Modules\Sales\Services\OrderHistory;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use App\Shared\Numbering\NextNumber;
use App\Shared\Support\CalendarDate;
use Brick\Math\BigDecimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Records a customer return of delivered goods, received and inspected in one
 * step (owner decisions 2026-12-03, BR-RET-01..06), in one transaction:
 *
 * - Each line refers to an original sales line; quantity never exceeds what was
 *   delivered minus earlier returns (checked under the order row lock).
 * - Value and cost come from the sale snapshot: the line's net price and its
 *   historical cost, pro rata, with the remainder on the last return of a line.
 * - Inventory RestockReturn puts saleable units back at that cost and writes
 *   damaged units off.
 * - One journal: Sales returns 4400 against Refund liabilities 2300 (refund now
 *   or later) or Courier receivable 1400 (COD goods the customer never paid
 *   for); Owned inventory 1500 / COGS 5000 for saleable cost; Inventory
 *   write-offs 5100 / COGS 5000 for damaged cost. Shipping income is never
 *   refunded.
 * - Refund now: PayRefund pays the whole refund due at once (2300 / treasury).
 * - The order becomes partially_returned or returned.
 *
 * Repeating the same operation key returns the original return.
 */
class RecordSalesReturn
{
    public const SOURCE_TYPE = 'sales_return';

    public const POSTING_PURPOSE = 'sales_return';

    public function __construct(
        private readonly TreasuryOptions $treasury,
        private readonly LedgerAccounts $ledgerAccounts,
        private readonly RestockReturn $restock,
        private readonly PostJournal $postJournal,
        private readonly PayRefund $payRefund,
        private readonly NextNumber $nextNumber,
        private readonly OrderHistory $history,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(SalesReturnEntry $entry): SalesReturn
    {
        $this->assertShape($entry);

        try {
            return DB::transaction(function () use ($entry) {
                $existing = $this->findByOperationKey($entry->operationKey);

                if ($existing !== null) {
                    return $existing;
                }

                return $this->record($entry);
            }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
        } catch (UniqueConstraintViolationException $exception) {
            // A concurrent submit of the same form won the race.
            $existing = $this->findByOperationKey($entry->operationKey, lock: true);

            if ($existing !== null) {
                return $existing;
            }

            throw $exception;
        }
    }

    private function record(SalesReturnEntry $entry): SalesReturn
    {
        $order = SalesOrder::query()->lockForUpdate()->find($entry->orderId)
            ?? $this->reject('order_not_found', 'RETURN_ORDER_NOT_FOUND');

        if (! $order->isReturnable()) {
            $this->reject('not_returnable', 'RETURN_ORDER_NOT_RETURNABLE');
        }

        if (! in_array($entry->settlement, ReturnSettlement::forChannel($order->channel), true)) {
            $this->reject('settlement_not_allowed', 'RETURN_SETTLEMENT_NOT_ALLOWED');
        }

        if ($entry->settlement === ReturnSettlement::RefundNow
            && ($entry->financialAccountId === null || $this->treasury->ledgerAccountId($entry->financialAccountId) === null)) {
            $this->reject('treasury_not_selectable', 'RETURN_TREASURY_NOT_SELECTABLE');
        }

        $validDate = CalendarDate::isValid($entry->returnDate)
            && $entry->returnDate <= CalendarDate::today()
            && $entry->returnDate >= $order->sale_date->toDateString();

        if (! $validDate) {
            $this->reject('invalid_date', 'RETURN_INVALID_DATE');
        }

        $rows = $this->priceRows($order, $entry);
        $total = Decimal::sum(array_map(fn (array $row) => $row['amount'], $rows));

        if (! $total->isPositive()) {
            $this->reject('zero_value', 'RETURN_ZERO_VALUE');
        }

        $costOf = fn (ReturnCondition $condition) => Decimal::sum(array_map(
            fn (array $row) => $row['cost'],
            array_filter($rows, fn (array $row) => $row['condition'] === $condition),
        ));
        $restocked = $costOf(ReturnCondition::Saleable);
        $writtenOff = $costOf(ReturnCondition::Damaged);
        $year = substr($entry->returnDate, 0, 4);

        $return = new SalesReturn;
        $return->number = $this->nextNumber->handle('sales_return:'.$year, 'RT-'.$year.'-');
        $return->sales_order_id = $order->id;
        $return->order_number = $order->number;
        $return->channel = $order->channel;
        $return->customer_id = $order->customer_id;
        $return->customer_name = $order->customer_name;
        $return->return_date = $entry->returnDate;
        $return->settlement = $entry->settlement;
        $return->location_id = $order->location_id;
        $return->currency = $order->currency;
        $return->total = Decimal::money($total);
        $return->cost_total = Decimal::money($restocked->plus($writtenOff));
        $return->restocked_cost = Decimal::money($restocked);
        $return->written_off_cost = Decimal::money($writtenOff);
        $return->refund_due = $entry->settlement === ReturnSettlement::NotPaid ? Decimal::money('0') : Decimal::money($total);
        $return->refunded_total = Decimal::money('0');
        $return->reason = mb_substr(trim($entry->reason), 0, 500);
        $return->operation_key = $entry->operationKey;
        $return->created_by = Auth::id();
        $return->save();

        foreach ($rows as $row) {
            /** @var SalesItem $item */
            $item = $row['item'];

            $line = new SalesReturnItem;
            $line->sales_return_id = $return->id;
            $line->sales_item_id = $item->id;
            $line->variant_id = $item->variant_id;
            $line->sku = $item->sku;
            $line->name = $item->name;
            $line->condition = $row['condition'];
            $line->quantity = $row['quantity'];
            $line->amount = Decimal::money($row['amount']);
            $line->unit_cost = Decimal::cost($row['cost']->dividedBy($row['quantity'], Decimal::COST_SCALE, Decimal::rounding()));
            $line->cost_total = Decimal::money($row['cost']);
            $line->damage_reason = $row['damage_reason'];
            $line->save();
        }

        $this->restock->handle(new StockReturn(
            warehouseId: $order->location_id,
            sourceType: self::SOURCE_TYPE,
            sourceId: $return->id,
            sourceReference: $return->number,
            businessDate: $entry->returnDate,
            reason: $return->reason,
            lines: array_map(fn (array $row) => new StockReturnLine(
                $row['item']->variant_id,
                $row['quantity'],
                Decimal::money($row['cost']),
                $row['condition'] === ReturnCondition::Damaged,
            ), $rows),
        ));

        $return->journal_entry_id = $this->postJournal->handle(new JournalDraft(
            sourceType: self::SOURCE_TYPE,
            sourceId: $return->id,
            purpose: self::POSTING_PURPOSE,
            businessDate: $entry->returnDate,
            lines: $this->journalLines($order, $return),
            description: __('sales::returns.journal.return', ['number' => $return->number, 'order' => $order->number]),
        ))->id;
        $return->save();

        $fromStatus = $order->status;
        $order->status = $this->fullyReturned($order) ? SalesOrderStatus::Returned : SalesOrderStatus::PartiallyReturned;
        $order->save();

        $this->history->record($order, 'return_recorded', $fromStatus, $order->fulfillment_status, $return->number.' — '.$return->reason);
        $this->audit->handle('sales_return.recorded', $return, after: $return->auditSnapshot() + ['lines' => count($rows)], reason: $return->reason);

        if ($entry->settlement === ReturnSettlement::RefundNow) {
            $this->payRefund->handle(new RefundPayment(
                operationKey: (string) Str::uuid(),
                returnId: $return->id,
                refundDate: $entry->returnDate,
                financialAccountId: (int) $entry->financialAccountId,
                amount: $return->refund_due,
            ));

            $return->refresh();
        }

        return $return;
    }

    /**
     * One row per sales line and condition, saleable first, priced from the sale
     * snapshot: value = line net total × units ÷ line quantity (half-up, piastres)
     * and the same for cost; the return that brings back a line's last units
     * takes the exact remainder of both (AR-VAL-09, AR-VAL-14).
     *
     * @return list<array{item: SalesItem, condition: ReturnCondition, quantity: int, amount: BigDecimal, cost: BigDecimal, damage_reason: ?string}>
     */
    private function priceRows(SalesOrder $order, SalesReturnEntry $entry): array
    {
        $items = SalesItem::query()->where('sales_order_id', $order->id)->get()->keyBy('id');

        $prior = SalesReturnItem::query()
            ->join('sales_returns', 'sales_returns.id', '=', 'sales_return_items.sales_return_id')
            ->where('sales_returns.sales_order_id', $order->id)
            ->groupBy('sales_return_items.sales_item_id')
            ->selectRaw('sales_return_items.sales_item_id, SUM(sales_return_items.quantity) AS quantity, SUM(sales_return_items.amount) AS amount, SUM(sales_return_items.cost_total) AS cost')
            ->get()
            ->keyBy('sales_item_id');

        $rows = [];
        $seen = [];

        foreach ($entry->lines as $line) {
            /** @var SalesItem|null $item */
            $item = $items->get($line->salesItemId);

            if ($item === null || isset($seen[$item->id]) || $item->cost_total === null) {
                $this->reject('invalid_line', 'RETURN_INVALID_LINE');
            }

            $seen[$item->id] = true;
            $before = $prior->get($item->id);
            $returnedQty = (int) ($before->quantity ?? 0);
            $returnedAmount = Decimal::of((string) ($before->amount ?? '0'));
            $returnedCost = Decimal::of((string) ($before->cost ?? '0'));
            $returnable = $item->quantity - $returnedQty;

            if ($line->saleableQuantity + $line->damagedQuantity > $returnable) {
                throw new BusinessRuleException(
                    __('sales::returns.errors.quantity_above_returnable', ['sku' => $item->sku, 'returnable' => $returnable]),
                    'RETURN_QUANTITY_ABOVE_RETURNABLE',
                );
            }

            $split = [
                [ReturnCondition::Saleable, $line->saleableQuantity, null],
                [ReturnCondition::Damaged, $line->damagedQuantity, $line->damageReason === null ? null : mb_substr(trim($line->damageReason), 0, 500)],
            ];

            foreach ($split as [$condition, $quantity, $damageReason]) {
                if ($quantity === 0) {
                    continue;
                }

                $isLast = $returnedQty + $quantity === $item->quantity;
                $amount = $isLast
                    ? Decimal::of($item->line_total)->minus($returnedAmount)
                    : Decimal::of($item->line_total)->multipliedBy($quantity)->dividedBy($item->quantity, Decimal::MONEY_SCALE, Decimal::rounding());
                $cost = $isLast
                    ? Decimal::of($item->cost_total)->minus($returnedCost)
                    : Decimal::of($item->cost_total)->multipliedBy($quantity)->dividedBy($item->quantity, Decimal::MONEY_SCALE, Decimal::rounding());

                $rows[] = [
                    'item' => $item,
                    'condition' => $condition,
                    'quantity' => $quantity,
                    'amount' => $amount,
                    'cost' => $cost,
                    'damage_reason' => $damageReason,
                ];

                $returnedQty += $quantity;
                $returnedAmount = $returnedAmount->plus($amount);
                $returnedCost = $returnedCost->plus($cost);
            }
        }

        return $rows;
    }

    /**
     * @return list<JournalLineDraft>
     */
    private function journalLines(SalesOrder $order, SalesReturn $return): array
    {
        $courierId = $order->channel === SalesChannel::Website ? $order->courier_id : null;

        $line = fn (string $code, string $debit, string $credit) => new JournalLineDraft(
            $this->ledgerAccounts->idForCode($code), debit: $debit, credit: $credit,
            courierId: $courierId, customerId: $order->customer_id, orderId: $order->id,
        );

        $settledTo = $return->settlement === ReturnSettlement::NotPaid ? LedgerAccounts::COURIER_RECEIVABLE : LedgerAccounts::REFUND_LIABILITIES;

        $lines = [
            $line(LedgerAccounts::SALES_RETURNS, $return->total, '0'),
            $line($settledTo, '0', $return->total),
        ];

        if (Decimal::of($return->restocked_cost)->isPositive()) {
            $lines[] = $line(LedgerAccounts::OWNED_INVENTORY, $return->restocked_cost, '0');
            $lines[] = $line(LedgerAccounts::COST_OF_GOODS_SOLD, '0', $return->restocked_cost);
        }

        if (Decimal::of($return->written_off_cost)->isPositive()) {
            $lines[] = $line(LedgerAccounts::INVENTORY_WRITE_OFFS, $return->written_off_cost, '0');
            $lines[] = $line(LedgerAccounts::COST_OF_GOODS_SOLD, '0', $return->written_off_cost);
        }

        return $lines;
    }

    /**
     * Every unit of every line has come back (this return included).
     */
    private function fullyReturned(SalesOrder $order): bool
    {
        $sold = (int) SalesItem::query()->where('sales_order_id', $order->id)->sum('quantity');
        $returned = (int) SalesReturnItem::query()
            ->join('sales_returns', 'sales_returns.id', '=', 'sales_return_items.sales_return_id')
            ->where('sales_returns.sales_order_id', $order->id)
            ->sum('sales_return_items.quantity');

        return $returned >= $sold;
    }

    private function assertShape(SalesReturnEntry $entry): void
    {
        $valid = Str::isUuid($entry->operationKey)
            && $entry->orderId > 0
            && trim($entry->reason) !== ''
            && $entry->lines !== [];

        $hasUnits = false;

        foreach ($entry->lines as $line) {
            $valid = $valid && $line->salesItemId > 0 && $line->saleableQuantity >= 0 && $line->damagedQuantity >= 0;
            $hasUnits = $hasUnits || $line->saleableQuantity + $line->damagedQuantity > 0;

            if ($line->damagedQuantity > 0 && ($line->damageReason === null || trim($line->damageReason) === '')) {
                $this->reject('damage_reason_required', 'RETURN_DAMAGE_REASON_REQUIRED');
            }
        }

        if (! $valid || ! $hasUnits) {
            $this->reject('invalid_return', 'RETURN_INVALID');
        }
    }

    private function findByOperationKey(string $operationKey, bool $lock = false): ?SalesReturn
    {
        return SalesReturn::query()
            ->where('operation_key', $operationKey)
            ->when($lock, fn ($query) => $query->sharedLock())
            ->first();
    }

    private function reject(string $key, string $code): never
    {
        throw new BusinessRuleException(__('sales::returns.errors.'.$key), $code);
    }
}
