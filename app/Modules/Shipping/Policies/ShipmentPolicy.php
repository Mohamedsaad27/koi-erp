<?php

namespace App\Modules\Shipping\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Shipping\Models\Shipment;

/**
 * Shipments are handled by any active staff member (owner decision 2026-12-03:
 * operations and owner share sales and shipping permissions).
 */
class ShipmentPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function view(User $actor, Shipment $shipment): bool
    {
        return $actor->isActive();
    }

    public function create(User $actor): bool
    {
        return $actor->isActive();
    }

    public function recordOutcome(User $actor, Shipment $shipment): bool
    {
        return $actor->isActive();
    }
}
