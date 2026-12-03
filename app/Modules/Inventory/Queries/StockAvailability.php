<?php

namespace App\Modules\Inventory\Queries;

use App\Modules\Inventory\Models\StockBalance;

/**
 * Public Inventory boundary: free owned quantity (on hand minus reserved) per
 * variant at a location, for pickers and form validation. Display and early
 * feedback only; the issuing action re-checks under row locks.
 */
class StockAvailability
{
    /**
     * @return array<int, int> variant id => available units (variants with free stock only)
     */
    public function atLocation(int $locationId): array
    {
        return StockBalance::query()
            ->where('location_id', $locationId)
            ->whereColumn('on_hand', '>', 'reserved')
            ->selectRaw('variant_id, SUM(on_hand - reserved) as available')
            ->groupBy('variant_id')
            ->pluck('available', 'variant_id')
            ->map(fn ($available) => (int) $available)
            ->all();
    }
}
