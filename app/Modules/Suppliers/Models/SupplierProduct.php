<?php

namespace App\Modules\Suppliers\Models;

use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Supplier offer for one variant: quoted cost, indicative availability and the
 * time it was last confirmed. It is never owned stock (BR-CAT-02, T02).
 *
 * @property int $id
 * @property int $supplier_id
 * @property int $variant_id
 * @property string|null $supplier_sku
 * @property string|null $quoted_cost
 * @property int|null $indicative_qty
 * @property Carbon|null $confirmed_at
 * @property RecordStatus $status
 * @property-read Supplier $supplier
 */
class SupplierProduct extends Model implements HasAuditSnapshot
{
    protected $table = 'supplier_products';

    /**
     * Cost, variant and status are set only by Suppliers actions.
     *
     * @var list<string>
     */
    protected $fillable = ['supplier_sku', 'indicative_qty'];

    protected function casts(): array
    {
        return [
            'quoted_cost' => 'decimal:4',
            'indicative_qty' => 'integer',
            'confirmed_at' => 'datetime',
            'status' => RecordStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Supplier offers are archived, never deleted.'));
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return HasMany<SupplierPriceHistory, $this>
     */
    public function priceHistory(): HasMany
    {
        return $this->hasMany(SupplierPriceHistory::class)->orderByDesc('effective_at')->orderByDesc('id');
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    /**
     * Cost is deliberately left out: the audit trail is visible beyond the owner.
     */
    public function auditSnapshot(): array
    {
        return [
            'supplier_id' => $this->supplier_id,
            'variant_id' => $this->variant_id,
            'supplier_sku' => $this->supplier_sku,
            'indicative_qty' => $this->indicative_qty,
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'status' => $this->status?->value,
        ];
    }
}
