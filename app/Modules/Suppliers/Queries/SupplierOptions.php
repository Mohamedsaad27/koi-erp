<?php

namespace App\Modules\Suppliers\Queries;

use App\Modules\Suppliers\Models\Supplier;
use App\Shared\Enums\RecordStatus;

/**
 * Public Suppliers boundary: supplier identifiers and names for other modules'
 * pickers and displays (e.g. Inventory stock locations).
 */
class SupplierOptions
{
    /**
     * Active suppliers, plus an optional current one even if archived.
     *
     * @return array<int, string>
     */
    public function selectable(?int $includeId = null): array
    {
        return Supplier::query()
            ->where(fn ($query) => $query->where('status', RecordStatus::Active->value)->when($includeId, fn ($q) => $q->orWhere('id', $includeId)))
            ->orderBy('name')
            ->limit(1000)
            ->pluck('name', 'id')
            ->all();
    }

    public function isSelectable(int $supplierId): bool
    {
        return Supplier::query()->whereKey($supplierId)->where('status', RecordStatus::Active->value)->exists();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function names(array $ids): array
    {
        return Supplier::query()->whereIn('id', $ids)->pluck('name', 'id')->all();
    }
}
