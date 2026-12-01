<?php

namespace App\Modules\Suppliers\Actions;

use App\Modules\Suppliers\Models\Supplier;
use App\Modules\Suppliers\Models\SupplierPriceHistory;
use App\Modules\Suppliers\Models\SupplierProduct;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Creates or updates a supplier offer (one per supplier + variant).
 *
 * The offer is indicative only: quantity and price are what the supplier
 * says, never owned stock (BR-CAT-02/03). Quoted cost is owner-only: a
 * cost from anyone else is refused, and every cost change writes one
 * append-only price-history row (BR-CAT-06).
 */
class SaveSupplierOffer
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @param  string|null  $quotedCost  null keeps the current cost unchanged
     */
    public function handle(
        Supplier $supplier,
        ?SupplierProduct $offer,
        ?int $variantId,
        ?string $supplierSku,
        ?int $indicativeQty,
        bool $confirmNow,
        ?string $quotedCost = null,
    ): SupplierProduct {
        if ($quotedCost !== null && Gate::denies('manageCosts', SupplierProduct::class)) {
            throw new BusinessRuleException(__('suppliers::offers.errors.cost_forbidden'), 'SUPPLIER_COST_FORBIDDEN');
        }

        try {
            return DB::transaction(function () use ($supplier, $offer, $variantId, $supplierSku, $indicativeQty, $confirmNow, $quotedCost) {
                $before = [];

                if ($offer === null) {
                    $offer = new SupplierProduct;
                    $offer->supplier_id = $supplier->id;
                    $offer->variant_id = (int) $variantId;
                    $offer->status = RecordStatus::Active;
                } else {
                    $offer = SupplierProduct::query()->lockForUpdate()->findOrFail($offer->id);
                    $before = $offer->auditSnapshot();
                }

                $offer->fill(['supplier_sku' => $supplierSku, 'indicative_qty' => $indicativeQty]);

                if ($confirmNow) {
                    $offer->confirmed_at = now();
                }

                $newCost = $quotedCost === null ? null : Decimal::cost($quotedCost);
                $costChanged = $newCost !== null && $newCost !== $offer->quoted_cost;

                if ($costChanged) {
                    $offer->quoted_cost = $newCost;
                }

                $offer->save();

                if ($costChanged) {
                    $history = new SupplierPriceHistory;
                    $history->supplier_product_id = $offer->id;
                    $history->cost = $newCost;
                    $history->effective_at = now();
                    $history->actor_id = Auth::id();
                    $history->save();
                }

                $this->audit->handle(
                    $before === [] ? 'supplier_offer.created' : 'supplier_offer.updated',
                    $offer,
                    before: $before,
                    after: $offer->auditSnapshot() + ($costChanged ? ['cost_changed' => true] : []),
                );

                return $offer;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException(__('suppliers::offers.errors.duplicate'), 'SUPPLIER_OFFER_DUPLICATE');
        }
    }
}
