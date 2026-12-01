<?php

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\Enums\CustomerType;
use App\Modules\Customers\Models\Customer;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Support\EgyptianPhone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a customer. The phone is stored normalized (01XXXXXXXXX)
 * and is unique in the database when present.
 */
class SaveCustomer
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(?Customer $customer, CustomerType $type, string $name, ?string $phone, ?string $address): Customer
    {
        $normalizedPhone = null;

        if ($phone !== null && trim($phone) !== '') {
            $normalizedPhone = EgyptianPhone::normalize($phone)
                ?? throw new BusinessRuleException(__('customers::customers.errors.invalid_phone'), 'CUSTOMER_INVALID_PHONE');
        }

        try {
            return DB::transaction(function () use ($customer, $type, $name, $normalizedPhone, $address) {
                $before = $customer?->auditSnapshot() ?? [];
                $customer ??= tap(new Customer, fn (Customer $new) => $new->status = RecordStatus::Active);

                $customer->fill(['name' => $name, 'address' => $address]);
                $customer->type = $type;
                $customer->normalized_phone = $normalizedPhone;
                $customer->save();

                $this->audit->handle($before === [] ? 'customer.created' : 'customer.updated', $customer, before: $before, after: $customer->auditSnapshot());

                return $customer;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException(__('customers::customers.errors.duplicate_phone'), 'CUSTOMER_DUPLICATE_PHONE');
        }
    }
}
