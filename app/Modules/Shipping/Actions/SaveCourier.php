<?php

namespace App\Modules\Shipping\Actions;

use App\Modules\Shipping\Models\Courier;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Support\EgyptianPhone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a courier. The name is unique; the phone is optional and
 * stored normalized (01XXXXXXXXX).
 */
class SaveCourier
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(?Courier $courier, string $name, ?string $phone, ?string $notes): Courier
    {
        $normalizedPhone = null;

        if ($phone !== null && trim($phone) !== '') {
            $normalizedPhone = EgyptianPhone::normalize($phone)
                ?? throw new BusinessRuleException(__('shipping::couriers.errors.invalid_phone'), 'COURIER_INVALID_PHONE');
        }

        try {
            return DB::transaction(function () use ($courier, $name, $normalizedPhone, $notes) {
                $before = $courier?->auditSnapshot() ?? [];
                $courier ??= tap(new Courier, fn (Courier $new) => $new->status = RecordStatus::Active);

                $courier->fill(['name' => $name, 'notes' => $notes]);
                $courier->normalized_phone = $normalizedPhone;
                $courier->save();

                $this->audit->handle($before === [] ? 'courier.created' : 'courier.updated', $courier, before: $before, after: $courier->auditSnapshot());

                return $courier;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException(__('shipping::couriers.errors.duplicate_name'), 'COURIER_DUPLICATE_NAME');
        }
    }
}
