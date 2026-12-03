<?php

namespace App\Modules\Customers\Queries;

use App\Modules\Customers\Enums\CustomerType;
use App\Modules\Customers\Models\Customer;
use App\Shared\Enums\RecordStatus;

/**
 * Public Customers boundary: customer identifiers and names for other modules'
 * pickers, documents and displays (Phase 4A: pharmacies for wholesale sales).
 */
class CustomerOptions
{
    /**
     * Active pharmacies, plus an optional current one even if archived.
     *
     * @return array<int, string>
     */
    public function pharmacies(?int $includeId = null): array
    {
        return Customer::query()
            ->where(fn ($query) => $query
                ->where(fn ($active) => $active->where('type', CustomerType::Pharmacy->value)->where('status', RecordStatus::Active->value))
                ->when($includeId, fn ($q) => $q->orWhere('id', $includeId)))
            ->orderBy('name')
            ->limit(1000)
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Active individual customers with their phone and address, for the COD
     * order form (contact details are copied into the order as a snapshot).
     *
     * @return array<int, array{name: string, phone: string|null, address: string|null}>
     */
    public function individuals(): array
    {
        return Customer::query()
            ->where('type', CustomerType::Individual->value)
            ->where('status', RecordStatus::Active->value)
            ->orderBy('name')
            ->limit(2000)
            ->get(['id', 'name', 'normalized_phone', 'address'])
            ->mapWithKeys(fn (Customer $customer) => [$customer->id => [
                'name' => $customer->name,
                'phone' => $customer->normalized_phone,
                'address' => $customer->address,
            ]])
            ->all();
    }

    public function isSelectableIndividual(int $customerId): bool
    {
        return Customer::query()
            ->whereKey($customerId)
            ->where('type', CustomerType::Individual->value)
            ->where('status', RecordStatus::Active->value)
            ->exists();
    }

    public function isSelectablePharmacy(int $customerId): bool
    {
        return Customer::query()
            ->whereKey($customerId)
            ->where('type', CustomerType::Pharmacy->value)
            ->where('status', RecordStatus::Active->value)
            ->exists();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function names(array $ids): array
    {
        return Customer::query()->whereIn('id', $ids)->pluck('name', 'id')->all();
    }
}
