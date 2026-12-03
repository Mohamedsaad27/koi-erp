<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Finance\Actions\PostJournal;
use App\Modules\Finance\DTOs\JournalDraft;
use App\Modules\Finance\DTOs\JournalLineDraft;
use App\Modules\Finance\Queries\LedgerAccounts;
use App\Modules\Inventory\Actions\DispatchStock;
use App\Modules\Inventory\DTOs\StockIssue;
use App\Modules\Inventory\DTOs\StockIssueLine;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesItem;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\CodOrderLock;
use App\Modules\Sales\Services\OrderHistory;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use App\Shared\Support\CalendarDate;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Public Sales boundary, called by Shipping: a confirmed, fully reserved COD
 * order is handed to a courier (owner decisions 2026-12-03). In the caller's
 * transaction:
 *
 * - Inventory DispatchStock consumes the reservations and moves the goods to
 *   transit at the moving average; that cost is written once on each line.
 * - Finance posts Inventory in transit 1510 / Owned inventory 1500 at that cost
 *   (left out when the goods carried no cost). No revenue: the sale happens at
 *   delivery.
 * - The courier snapshot (id and name, from Shipping) is stored on the order.
 */
class DispatchCodOrder
{
    public const POSTING_PURPOSE = 'cod_dispatch';

    public function __construct(
        private readonly DispatchStock $dispatchStock,
        private readonly PostJournal $postJournal,
        private readonly LedgerAccounts $ledgerAccounts,
        private readonly OrderHistory $history,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(int $orderId, int $courierId, string $courierName): SalesOrder
    {
        if ($courierId <= 0 || trim($courierName) === '') {
            throw new LogicException('A dispatch needs the courier snapshot.');
        }

        return DB::transaction(function () use ($orderId, $courierId, $courierName) {
            $order = CodOrderLock::lock($orderId);

            if ($order->status !== SalesOrderStatus::Confirmed || $order->fulfillment_status !== FulfillmentStatus::Allocated) {
                throw new BusinessRuleException(__('sales::orders.errors.not_ready_to_ship'), 'ORDER_NOT_READY_TO_SHIP');
            }

            $before = $order->auditSnapshot();
            $today = CalendarDate::today();
            $items = $order->items()->get();

            $movements = collect($this->dispatchStock->handle(new StockIssue(
                locationId: $order->location_id,
                sourceType: ConfirmCodOrder::SOURCE_TYPE,
                sourceId: $order->id,
                sourceReference: $order->number,
                businessDate: $today,
                lines: $items->map(fn (SalesItem $item) => new StockIssueLine($item->variant_id, $item->quantity))->all(),
            )))->keyBy(fn (StockMovement $movement) => $movement->variant_id);

            $costs = [];

            foreach ($items as $item) {
                $cost = Decimal::of($movements[$item->variant_id]->signed_value)->negated();
                $costs[] = $cost;

                $item->unit_cost = Decimal::cost($cost->dividedBy($item->quantity, Decimal::COST_SCALE, Decimal::rounding()));
                $item->cost_total = Decimal::money($cost);
                $item->save();
            }

            $order->cost_total = Decimal::money(Decimal::sum($costs));
            $order->courier_id = $courierId;
            $order->courier_name = mb_substr(trim($courierName), 0, 150);
            $order->dispatched_on = $today;
            $order->fulfillment_status = FulfillmentStatus::Shipped;

            if (Decimal::of($order->cost_total)->isPositive()) {
                $order->dispatch_journal_id = $this->postJournal->handle(new JournalDraft(
                    sourceType: ConfirmCodOrder::SOURCE_TYPE,
                    sourceId: $order->id,
                    purpose: self::POSTING_PURPOSE,
                    businessDate: $today,
                    lines: [
                        $this->line($order, LedgerAccounts::INVENTORY_IN_TRANSIT, $order->cost_total, '0'),
                        $this->line($order, LedgerAccounts::OWNED_INVENTORY, '0', $order->cost_total),
                    ],
                    description: __('sales::orders.journal.dispatch', ['number' => $order->number, 'courier' => $order->courier_name]),
                ))->id;
            }

            $order->save();

            $this->history->record($order, 'dispatched', SalesOrderStatus::Confirmed, FulfillmentStatus::Allocated);
            $this->audit->handle('sales_order.dispatched', $order, before: $before, after: $order->auditSnapshot());

            return $order;
        }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
    }

    private function line(SalesOrder $order, string $code, string $debit, string $credit): JournalLineDraft
    {
        return new JournalLineDraft(
            $this->ledgerAccounts->idForCode($code), debit: $debit, credit: $credit,
            courierId: $order->courier_id, customerId: $order->customer_id, orderId: $order->id,
        );
    }
}
