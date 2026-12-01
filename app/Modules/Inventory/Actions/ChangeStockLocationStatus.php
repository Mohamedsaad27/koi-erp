<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Models\StockLocation;
use App\Shared\Actions\ChangeRecordStatus;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;

/**
 * System locations (transit, returns) are always active.
 */
class ChangeStockLocationStatus
{
    public function __construct(private readonly ChangeRecordStatus $changeRecordStatus) {}

    public function handle(StockLocation $location, RecordStatus $status, ?string $reason = null): StockLocation
    {
        if ($location->is_system) {
            throw new BusinessRuleException(__('inventory::locations.errors.system_archive'), 'LOCATION_SYSTEM_ARCHIVE');
        }

        return $this->changeRecordStatus->handle($location, $status, 'stock_location', $reason);
    }
}
