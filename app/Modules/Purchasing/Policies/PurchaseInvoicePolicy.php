<?php

namespace App\Modules\Purchasing\Policies;

use App\Modules\Access\Models\User;
use App\Modules\Purchasing\Models\PurchaseInvoice;

/**
 * Operations staff may record cash purchases and see their costs (owner decision
 * 2026-12-02). Cancelling a posted purchase is owner-only.
 */
class PurchaseInvoicePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function view(User $actor, PurchaseInvoice $invoice): bool
    {
        return $actor->isActive();
    }

    public function create(User $actor): bool
    {
        return $actor->isActive();
    }

    public function cancel(User $actor, PurchaseInvoice $invoice): bool
    {
        return $actor->isOwner() && $actor->isActive();
    }
}
