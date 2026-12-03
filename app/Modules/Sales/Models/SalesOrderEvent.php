<?php

namespace App\Modules\Sales\Models;

use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Append-only status history of a sales order (BR-ORD-08): what happened, the
 * status and fulfillment before and after, who did it and why.
 *
 * @property int $id
 * @property int $sales_order_id
 * @property string $event
 * @property string|null $from_status
 * @property string $to_status
 * @property string|null $from_fulfillment
 * @property string|null $to_fulfillment
 * @property string|null $reason
 * @property int|null $actor_id
 * @property Carbon $created_at
 */
class SalesOrderEvent extends Model
{
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Order history is append-only.'));
        static::deleting(fn () => throw new LogicException('Order history is append-only.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
