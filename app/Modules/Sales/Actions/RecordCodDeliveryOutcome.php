<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Finance\Actions\PostJournal;
use App\Modules\Finance\DTOs\JournalDraft;
use App\Modules\Finance\DTOs\JournalLineDraft;
use App\Modules\Finance\Queries\LedgerAccounts;
use App\Modules\Inventory\Actions\DeliverStock;
use App\Modules\Inventory\Actions\ReturnTransitStock;
use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesOrderStatus;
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
 * Public Sales boundary, called by Shipping: what happened to a dispatched COD
 * order (owner decisions 2026-12-03). The whole order is delivered or fails;
 * there are no partial deliveries in this slice.
 *
 * - delivered (from shipped, or from failed while the goods are still with the
 *   courier): the sale is recognized on the delivery date. Courier receivable
 *   1400 for the total; Website sales 4100 for the goods and Shipping income
 *   4300 for the shipping charge; COGS 5000 / Inventory in transit 1510 at the
 *   cost fixed at dispatch. The cash arrives later through courier settlement.
 * - failed (from shipped): state only. The goods stay in transit with the
 *   courier; no sale, no posting (BR-ORD-14).
 * - receivedBack (from failed): the goods re-enter the warehouse at the cost they
 *   left with (Owned inventory 1500 / Inventory in transit 1510) and the order is
 *   closed as "delivery failed".
 */
class RecordCodDeliveryOutcome
{
    public const DELIVERY_PURPOSE = 'cod_delivery';

    public const RETURN_PURPOSE = 'cod_return';

    public function __construct(
        private readonly DeliverStock $deliverStock,
        private readonly ReturnTransitStock $returnStock,
        private readonly PostJournal $postJournal,
        private readonly LedgerAccounts $ledgerAccounts,
        private readonly OrderHistory $history,
        private readonly RecordAudit $audit,
    ) {}

    public function delivered(int $orderId, string $deliveryDate): SalesOrder
    {
        return DB::transaction(function () use ($orderId, $deliveryDate) {
            $order = CodOrderLock::lock($orderId);
            $fromFulfillment = $order->fulfillment_status;

            $deliverable = $order->status === SalesOrderStatus::Confirmed
                && in_array($fromFulfillment, [FulfillmentStatus::Shipped, FulfillmentStatus::Failed], true);

            if (! $deliverable) {
                throw new BusinessRuleException(__('sales::orders.errors.not_in_transit'), 'ORDER_NOT_IN_TRANSIT');
            }

            $validDate = CalendarDate::isValid($deliveryDate)
                && $deliveryDate <= CalendarDate::today()
                && $deliveryDate >= $order->dispatched_on->toDateString();

            if (! $validDate) {
                throw new BusinessRuleException(__('sales::orders.errors.invalid_delivery_date'), 'ORDER_INVALID_DELIVERY_DATE');
            }

            $before = $order->auditSnapshot();

            $delivered = $this->deliverStock->handle(ConfirmCodOrder::SOURCE_TYPE, $order->id, $order->number, $deliveryDate);
            $cost = Decimal::sum(array_map(fn ($movement) => Decimal::of($movement->signed_value)->negated(), $delivered));

            if (! $cost->isEqualTo(Decimal::of($order->cost_total))) {
                throw new LogicException('Delivered cost differs from the cost fixed at dispatch.');
            }

            $order->status = SalesOrderStatus::Completed;
            $order->fulfillment_status = FulfillmentStatus::Delivered;
            $order->sale_date = $deliveryDate;
            $order->posted_at = now();
            $order->journal_entry_id = $this->postJournal->handle(new JournalDraft(
                sourceType: ConfirmCodOrder::SOURCE_TYPE,
                sourceId: $order->id,
                purpose: self::DELIVERY_PURPOSE,
                businessDate: $deliveryDate,
                lines: $this->deliveryLines($order),
                description: __('sales::orders.journal.delivery', ['number' => $order->number, 'courier' => $order->courier_name]),
            ))->id;
            $order->save();

            $this->history->record($order, 'delivered', SalesOrderStatus::Confirmed, $fromFulfillment);
            $this->audit->handle('sales_order.delivered', $order, before: $before, after: $order->auditSnapshot());

            return $order;
        }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
    }

    public function failed(int $orderId, string $reason): SalesOrder
    {
        $reason = $this->requireReason($reason);

        return DB::transaction(function () use ($orderId, $reason) {
            $order = CodOrderLock::lock($orderId);

            if ($order->status !== SalesOrderStatus::Confirmed || $order->fulfillment_status !== FulfillmentStatus::Shipped) {
                throw new BusinessRuleException(__('sales::orders.errors.not_shipped'), 'ORDER_NOT_SHIPPED');
            }

            $before = $order->auditSnapshot();
            $order->fulfillment_status = FulfillmentStatus::Failed;
            $order->save();

            $this->history->record($order, 'delivery_failed', SalesOrderStatus::Confirmed, FulfillmentStatus::Shipped, $reason);
            $this->audit->handle('sales_order.delivery_failed', $order, before: $before, after: $order->auditSnapshot(), reason: $reason);

            return $order;
        }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
    }

    public function receivedBack(int $orderId, string $reason): SalesOrder
    {
        $reason = $this->requireReason($reason);

        return DB::transaction(function () use ($orderId, $reason) {
            $order = CodOrderLock::lock($orderId);

            if ($order->status !== SalesOrderStatus::Confirmed || $order->fulfillment_status !== FulfillmentStatus::Failed) {
                throw new BusinessRuleException(__('sales::orders.errors.not_failed'), 'ORDER_NOT_FAILED');
            }

            $before = $order->auditSnapshot();
            $today = CalendarDate::today();

            $this->returnStock->handle(ConfirmCodOrder::SOURCE_TYPE, $order->id, $order->number, $today, $reason);

            if (Decimal::of($order->cost_total)->isPositive()) {
                $order->return_journal_id = $this->postJournal->handle(new JournalDraft(
                    sourceType: ConfirmCodOrder::SOURCE_TYPE,
                    sourceId: $order->id,
                    purpose: self::RETURN_PURPOSE,
                    businessDate: $today,
                    lines: [
                        $this->line($order, LedgerAccounts::OWNED_INVENTORY, $order->cost_total, '0'),
                        $this->line($order, LedgerAccounts::INVENTORY_IN_TRANSIT, '0', $order->cost_total),
                    ],
                    description: __('sales::orders.journal.return', ['number' => $order->number]),
                ))->id;
            }

            $order->status = SalesOrderStatus::DeliveryFailed;
            $order->fulfillment_status = FulfillmentStatus::Returned;
            $order->save();

            $this->history->record($order, 'returned_received', SalesOrderStatus::Confirmed, FulfillmentStatus::Failed, $reason);
            $this->audit->handle('sales_order.returned_received', $order, before: $before, after: $order->auditSnapshot(), reason: $reason);

            return $order;
        }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
    }

    /**
     * Courier receivable for everything the courier collects; goods and shipping
     * charge as separate revenue; cost moves from transit to COGS.
     *
     * @return list<JournalLineDraft>
     */
    private function deliveryLines(SalesOrder $order): array
    {
        $lines = [
            $this->line($order, LedgerAccounts::COURIER_RECEIVABLE, $order->total, '0'),
            $this->line($order, LedgerAccounts::WEBSITE_SALES, '0', $order->itemsTotal()),
        ];

        if (Decimal::of($order->shipping_fee)->isPositive()) {
            $lines[] = $this->line($order, LedgerAccounts::SHIPPING_INCOME, '0', $order->shipping_fee);
        }

        if (Decimal::of($order->cost_total)->isPositive()) {
            $lines[] = $this->line($order, LedgerAccounts::COST_OF_GOODS_SOLD, $order->cost_total, '0');
            $lines[] = $this->line($order, LedgerAccounts::INVENTORY_IN_TRANSIT, '0', $order->cost_total);
        }

        return $lines;
    }

    private function line(SalesOrder $order, string $code, string $debit, string $credit): JournalLineDraft
    {
        return new JournalLineDraft(
            $this->ledgerAccounts->idForCode($code), debit: $debit, credit: $credit,
            courierId: $order->courier_id, customerId: $order->customer_id, orderId: $order->id,
        );
    }

    private function requireReason(string $reason): string
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new BusinessRuleException(__('sales::orders.errors.outcome_reason_required'), 'ORDER_REASON_REQUIRED');
        }

        return $reason;
    }
}
