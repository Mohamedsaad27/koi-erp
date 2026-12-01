<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Models\StockLocation;
use App\Shared\Audit\RecordAudit;
use Illuminate\Support\Facades\DB;

/**
 * Renames a location. Type and supplier are fixed after creation so future
 * stock history keeps its meaning.
 */
class UpdateStockLocation
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(StockLocation $location, string $name): StockLocation
    {
        return DB::transaction(function () use ($location, $name) {
            $location = StockLocation::query()->lockForUpdate()->findOrFail($location->id);
            $before = $location->auditSnapshot();

            $location->name = $name;
            $location->save();

            $this->audit->handle('stock_location.updated', $location, before: $before, after: $location->auditSnapshot());

            return $location;
        });
    }
}
