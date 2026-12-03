<?php

namespace App\Modules\Shipping\Actions;

use App\Modules\Sales\Actions\DispatchCodOrder;
use App\Modules\Sales\Actions\RecordCashSale;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Models\Courier;
use App\Modules\Shipping\Models\Shipment;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Numbering\NextNumber;
use App\Shared\Support\CalendarDate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Hands a ready COD order to an active courier (Phase 4B-2). In one transaction
 * Sales DispatchCodOrder moves the goods to transit and posts 1510 / 1500, and
 * the shipment is recorded with the amount the courier must collect. Repeating
 * the same form submit (operation key) returns the original shipment.
 */
class DispatchShipment
{
    public function __construct(
        private readonly DispatchCodOrder $dispatchOrder,
        private readonly NextNumber $nextNumber,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(string $operationKey, int $orderId, int $courierId, ?string $trackingNumber): Shipment
    {
        if (! Str::isUuid($operationKey) || $orderId <= 0 || $courierId <= 0) {
            throw new BusinessRuleException(__('shipping::shipments.errors.invalid_dispatch'), 'SHIPMENT_INVALID');
        }

        $trackingNumber = $trackingNumber === null || trim($trackingNumber) === '' ? null : mb_substr(trim($trackingNumber), 0, 100);

        try {
            return DB::transaction(function () use ($operationKey, $orderId, $courierId, $trackingNumber) {
                $existing = Shipment::query()->where('operation_key', $operationKey)->first();

                if ($existing !== null) {
                    return $existing;
                }

                $courier = Courier::query()->sharedLock()->find($courierId);

                if ($courier === null || $courier->status !== RecordStatus::Active) {
                    throw new BusinessRuleException(__('shipping::shipments.errors.courier_not_selectable'), 'SHIPMENT_COURIER_NOT_SELECTABLE');
                }

                $order = $this->dispatchOrder->handle($orderId, $courier->id, $courier->name);
                $year = substr(CalendarDate::today(), 0, 4);

                $shipment = new Shipment;
                $shipment->number = $this->nextNumber->handle('shipment:'.$year, 'SH-'.$year.'-');
                $shipment->sales_order_id = $order->id;
                $shipment->order_number = $order->number;
                $shipment->courier_id = $courier->id;
                $shipment->tracking_number = $trackingNumber;
                $shipment->status = ShipmentStatus::InTransit;
                $shipment->expected_cod = $order->total;
                $shipment->dispatched_on = $order->dispatched_on->toDateString();
                $shipment->dispatched_by = Auth::id();
                $shipment->operation_key = $operationKey;
                $shipment->save();

                $this->audit->handle('shipment.dispatched', $shipment, after: $shipment->auditSnapshot());

                return $shipment;
            }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
        } catch (UniqueConstraintViolationException $exception) {
            // A concurrent submit of the same form won the race.
            $existing = Shipment::query()->where('operation_key', $operationKey)->sharedLock()->first();

            if ($existing !== null) {
                return $existing;
            }

            throw $exception;
        }
    }
}
