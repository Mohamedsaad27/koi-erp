<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Customers\Queries\CustomerOptions;
use App\Modules\Finance\Actions\PostJournal;
use App\Modules\Finance\DTOs\JournalDraft;
use App\Modules\Finance\DTOs\JournalLineDraft;
use App\Modules\Finance\Queries\LedgerAccounts;
use App\Modules\Finance\Queries\TreasuryOptions;
use App\Modules\Inventory\Actions\IssueOwnedStock;
use App\Modules\Inventory\DTOs\StockIssue;
use App\Modules\Inventory\DTOs\StockIssueLine;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Sales\DTOs\CashSale;
use App\Modules\Sales\DTOs\CashSaleLine;
use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesItem;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SaleLinePricer;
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
 * Records a wholesale cash sale to a pharmacy (owner decisions 2026-12-03): the
 * sale invoice, the issue of its goods from the KOI warehouse and the cash
 * received, in one transaction. Revenue and cost are recognized at once because
 * the goods are handed over at save (delivery).
 *
 * Totals are computed here; nothing from the client is trusted. Inventory's
 * IssueOwnedStock takes the goods out at the moving average and returns the cost
 * of each line. Finance posts one balanced entry: debit the treasury account,
 * credit Wholesale sales 4200 (sale total); debit COGS 5000, credit Owned
 * inventory 1500 (issued cost), with customer and order dimensions. Repeating
 * the same operation key returns the original sale.
 */
class RecordCashSale
{
    public const SOURCE_TYPE = 'sales_order';

    public const POSTING_PURPOSE = 'cash_sale';

    /** Bounded retries when MySQL picks this transaction as a deadlock victim. */
    public const DEADLOCK_ATTEMPTS = 3;

    public function __construct(
        private readonly CustomerOptions $customers,
        private readonly FindVariant $variants,
        private readonly TreasuryOptions $treasury,
        private readonly LedgerAccounts $ledgerAccounts,
        private readonly IssueOwnedStock $issueStock,
        private readonly PostJournal $postJournal,
        private readonly NextNumber $nextNumber,
        private readonly RecordAudit $audit,
        private readonly SaleLinePricer $pricer,
    ) {}

    public function handle(CashSale $sale): SalesOrder
    {
        $lines = $this->priceLines($sale);

        try {
            return DB::transaction(function () use ($sale, $lines) {
                $existing = $this->findByOperationKey($sale->operationKey);

                if ($existing !== null) {
                    return $existing;
                }

                return $this->record($sale, $lines);
            }, attempts: self::DEADLOCK_ATTEMPTS);
        } catch (UniqueConstraintViolationException $exception) {
            // A concurrent submit of the same form won the race.
            $existing = $this->findByOperationKey($sale->operationKey, lock: true);

            if ($existing !== null) {
                return $existing;
            }

            throw $exception;
        }
    }

    /**
     * @param  list<array{line: CashSaleLine, total: BigDecimal}>  $lines
     */
    private function record(CashSale $sale, array $lines): SalesOrder
    {
        if (! $this->customers->isSelectablePharmacy($sale->customerId)) {
            $this->reject('customer_not_selectable', 'SALE_CUSTOMER_NOT_SELECTABLE');
        }

        $treasuryLedgerId = $this->treasury->ledgerAccountId($sale->financialAccountId);

        if ($treasuryLedgerId === null) {
            $this->reject('treasury_not_selectable', 'SALE_TREASURY_NOT_SELECTABLE');
        }

        $variants = $this->variants->selectableBySkus(array_map(fn (array $row) => $row['line']->sku, $lines));
        $total = Decimal::sum(array_map(fn (array $row) => $row['total'], $lines));
        $year = substr($sale->saleDate, 0, 4);

        $order = new SalesOrder;
        $order->number = $this->nextNumber->handle('sales_order:'.$year, 'SO-'.$year.'-');
        $order->channel = SalesChannel::Wholesale;
        $order->customer_id = $sale->customerId;
        $order->customer_name = $this->customers->names([$sale->customerId])[$sale->customerId];
        $order->order_date = $sale->saleDate;
        $order->sale_date = $sale->saleDate;
        $order->financial_account_id = $sale->financialAccountId;
        $order->location_id = $sale->locationId;
        $order->currency = config('koi.money.currency');
        $order->total = Decimal::money($total);
        $order->cost_total = Decimal::money('0');
        $order->status = SalesOrderStatus::Completed;
        $order->notes = $sale->notes;
        $order->operation_key = $sale->operationKey;
        $order->created_by = Auth::id();
        $order->posted_at = now();
        $order->save();

        $resolved = [];

        foreach ($lines as $row) {
            $variant = $variants[mb_strtoupper(trim($row['line']->sku))] ?? null;

            if ($variant === null) {
                $this->reject('variant_not_selectable', 'SALE_VARIANT_NOT_SELECTABLE');
            }

            $resolved[] = $row + ['variant' => $variant];
        }

        $movements = collect($this->issueStock->handle(new StockIssue(
            locationId: $sale->locationId,
            sourceType: self::SOURCE_TYPE,
            sourceId: $order->id,
            sourceReference: $order->number,
            businessDate: $sale->saleDate,
            lines: array_map(fn (array $row) => new StockIssueLine($row['variant']['id'], $row['line']->quantity), $resolved),
        )))->keyBy(fn (StockMovement $movement) => $movement->variant_id);

        $costs = [];

        foreach ($resolved as $index => $row) {
            $cost = Decimal::of($movements[$row['variant']['id']]->signed_value)->negated();
            $costs[] = $cost;

            $item = new SalesItem;
            $item->sales_order_id = $order->id;
            $item->line_no = $index + 1;
            $item->variant_id = $row['variant']['id'];
            $item->sku = $row['variant']['sku'];
            $item->name = mb_substr($row['variant']['name'], 0, 255);
            $item->quantity = $row['line']->quantity;
            $item->unit_price = Decimal::money($row['line']->unitPrice);
            $item->discount = Decimal::money($row['line']->discount);
            $item->line_total = Decimal::money($row['total']);
            $item->unit_cost = Decimal::cost($cost->dividedBy($row['line']->quantity, Decimal::COST_SCALE, Decimal::rounding()));
            $item->cost_total = Decimal::money($cost);
            $item->save();
        }

        $order->cost_total = Decimal::money(Decimal::sum($costs));

        $journal = $this->postJournal->handle(new JournalDraft(
            sourceType: self::SOURCE_TYPE,
            sourceId: $order->id,
            purpose: self::POSTING_PURPOSE,
            businessDate: $sale->saleDate,
            lines: $this->journalLines($order, $treasuryLedgerId),
            description: __('sales::wholesale.journal_description', ['number' => $order->number]),
        ));

        $order->journal_entry_id = $journal->id;
        $order->save();

        $this->audit->handle('sales_order.posted', $order, after: $order->auditSnapshot() + ['lines' => count($lines)]);

        return $order;
    }

    /**
     * Cash and revenue for the sale total; COGS against Owned inventory for the
     * issued cost (left out when the goods carried no cost).
     *
     * @return list<JournalLineDraft>
     */
    private function journalLines(SalesOrder $order, int $treasuryLedgerId): array
    {
        $line = fn (int $accountId, string $debit, string $credit) => new JournalLineDraft(
            $accountId, debit: $debit, credit: $credit, customerId: $order->customer_id, orderId: $order->id,
        );

        $lines = [
            $line($treasuryLedgerId, $order->total, '0'),
            $line($this->ledgerAccounts->idForCode(LedgerAccounts::WHOLESALE_SALES), '0', $order->total),
        ];

        if (Decimal::of($order->cost_total)->isPositive()) {
            $lines[] = $line($this->ledgerAccounts->idForCode(LedgerAccounts::COST_OF_GOODS_SOLD), $order->cost_total, '0');
            $lines[] = $line($this->ledgerAccounts->idForCode(LedgerAccounts::OWNED_INVENTORY), '0', $order->cost_total);
        }

        return $lines;
    }

    /**
     * Header checks, then server-side line pricing (SaleLinePricer).
     *
     * @return list<array{line: CashSaleLine, total: BigDecimal}>
     */
    private function priceLines(CashSale $sale): array
    {
        $validHeader = Str::isUuid($sale->operationKey)
            && $sale->customerId > 0
            && $sale->financialAccountId > 0
            && $sale->locationId > 0
            && $sale->lines !== [];

        if (! $validHeader) {
            $this->reject('invalid_sale', 'SALE_INVALID');
        }

        if (! CalendarDate::isValid($sale->saleDate) || $sale->saleDate > CalendarDate::today()) {
            $this->reject('invalid_date', 'SALE_INVALID_DATE');
        }

        return $this->pricer->price($sale->lines, 'sales::wholesale.errors');
    }

    private function findByOperationKey(string $operationKey, bool $lock = false): ?SalesOrder
    {
        return SalesOrder::query()
            ->where('operation_key', $operationKey)
            ->when($lock, fn ($query) => $query->sharedLock())
            ->first();
    }

    private function reject(string $key, string $code): never
    {
        throw new BusinessRuleException(__('sales::wholesale.errors.'.$key), $code);
    }
}
