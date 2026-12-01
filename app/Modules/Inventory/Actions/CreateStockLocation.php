<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Suppliers\Queries\SupplierOptions;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/**
 * Creates a supplier or internal location. Supplier locations are created
 * manually (no automatic location per supplier while ownership is open), and
 * transit/returns exist only as seeded system locations.
 */
class CreateStockLocation
{
    public function __construct(
        private readonly SupplierOptions $suppliers,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(string $name, LocationType $type, ?int $supplierId): StockLocation
    {
        if (! in_array($type, LocationType::creatable(), true)) {
            throw new BusinessRuleException(__('inventory::locations.errors.system_type'), 'LOCATION_SYSTEM_TYPE');
        }

        if ($type === LocationType::Supplier && ($supplierId === null || ! $this->suppliers->isSelectable($supplierId))) {
            throw new BusinessRuleException(__('inventory::locations.errors.supplier_required'), 'LOCATION_SUPPLIER_REQUIRED');
        }

        return DB::transaction(function () use ($name, $type, $supplierId) {
            $location = new StockLocation(['name' => $name]);
            $location->type = $type;
            $location->supplier_id = $type === LocationType::Supplier ? $supplierId : null;
            $location->is_system = false;
            $location->status = RecordStatus::Active;
            $location->save();

            $this->audit->handle('stock_location.created', $location, after: $location->auditSnapshot());

            return $location;
        });
    }
}
