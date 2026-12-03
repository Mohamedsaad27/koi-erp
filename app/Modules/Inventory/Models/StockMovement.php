<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Access\Models\User;
use App\Modules\Inventory\Enums\MovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Immutable stock movement (BR-INV-10). Corrections are new movements, never edits.
 *
 * @property int $id
 * @property int $variant_id
 * @property int $location_id
 * @property int $batch_id
 * @property int $signed_qty
 * @property string $signed_value
 * @property string $unit_cost
 * @property MovementType $movement_type
 * @property string $source_type
 * @property int $source_id
 * @property string|null $source_reference
 * @property string $operation_key
 * @property Carbon $business_date
 * @property int|null $actor_id
 * @property string|null $reason
 * @property Carbon|null $created_at
 */
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'signed_qty' => 'integer',
            'signed_value' => 'decimal:4',
            'unit_cost' => 'decimal:4',
            'movement_type' => MovementType::class,
            'source_id' => 'integer',
            'business_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Stock movements are immutable.'));
        static::deleting(fn () => throw new LogicException('Stock movements are immutable.'));
    }
}
