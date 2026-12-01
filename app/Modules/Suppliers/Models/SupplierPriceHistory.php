<?php

namespace App\Modules\Suppliers\Models;

use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Append-only record of quoted cost changes (BR-CAT-06).
 *
 * @property int $id
 * @property int $supplier_product_id
 * @property string $cost
 * @property Carbon $effective_at
 * @property int|null $actor_id
 */
class SupplierPriceHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'supplier_price_history';

    /** @var list<string> */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:4',
            'effective_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Price history is append-only.'));
        static::deleting(fn () => throw new LogicException('Price history is append-only.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
