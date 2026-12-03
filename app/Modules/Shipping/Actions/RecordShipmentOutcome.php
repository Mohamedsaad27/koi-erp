<?php

namespace App\Modules\Shipping\Actions;

use App\Modules\Sales\Actions\RecordCashSale;
use App\Modules\Sales\Actions\RecordCodDeliveryOutcome;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Models\Shipment;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * What the courier reports for a shipment (owner decisions 2026-12-03): the
 * whole order delivered; failed (goods still with the courier, may still be
 * delivered); or, after a failure, the goods received back in the warehouse.
 * Each step calls the matching Sales action in the same transaction. Repeating
 * a step that already happened returns the shipment unchanged.
 */
class RecordShipmentOutcome
{
    public function __construct(
        private readonly RecordCodDeliveryOutcome $orderOutcome,
        private readonly RecordAudit $audit,
    ) {}

    public function delivered(Shipment $shipment, string $deliveryDate): Shipment
    {
        return $this->transition($shipment, ShipmentStatus::Delivered, [ShipmentStatus::InTransit, ShipmentStatus::Failed], function (Shipment $shipment) use ($deliveryDate) {
            $this->orderOutcome->delivered($shipment->sales_order_id, $deliveryDate);
            $shipment->delivered_on = $deliveryDate;
            $shipment->delivered_at = now();
            $shipment->delivered_by = Auth::id();
        }, 'shipment.delivered');
    }

    public function failed(Shipment $shipment, string $reason): Shipment
    {
        return $this->transition($shipment, ShipmentStatus::Failed, [ShipmentStatus::InTransit], function (Shipment $shipment) use ($reason) {
            $this->orderOutcome->failed($shipment->sales_order_id, $reason);
            $shipment->failed_at = now();
            $shipment->failed_by = Auth::id();
            $shipment->failure_reason = mb_substr(trim($reason), 0, 500);
        }, 'shipment.failed', $reason);
    }

    public function receivedBack(Shipment $shipment, string $reason): Shipment
    {
        return $this->transition($shipment, ShipmentStatus::Returned, [ShipmentStatus::Failed], function (Shipment $shipment) use ($reason) {
            $this->orderOutcome->receivedBack($shipment->sales_order_id, $reason);
            $shipment->returned_at = now();
            $shipment->returned_by = Auth::id();
        }, 'shipment.returned', $reason);
    }

    /**
     * @param  list<ShipmentStatus>  $from
     * @param  callable(Shipment): void  $apply
     */
    private function transition(Shipment $shipment, ShipmentStatus $to, array $from, callable $apply, string $auditAction, ?string $reason = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $to, $from, $apply, $auditAction, $reason) {
            $shipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);

            if ($shipment->status === $to) {
                return $shipment;
            }

            if (! in_array($shipment->status, $from, true)) {
                throw new BusinessRuleException(__('shipping::shipments.errors.invalid_transition'), 'SHIPMENT_INVALID_TRANSITION');
            }

            $before = $shipment->auditSnapshot();
            $apply($shipment);
            $shipment->status = $to;
            $shipment->save();

            $this->audit->handle($auditAction, $shipment, before: $before, after: $shipment->auditSnapshot(), reason: $reason);

            return $shipment;
        }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
    }
}
