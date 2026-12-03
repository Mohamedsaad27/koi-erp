<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Inventory\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Units of one variant held for one source document line. Written only by
 * Inventory's reservation actions; after creation only the release/consume
 * fields change, once.
 *
 * @property int $id
 * @property int $variant_id
 * @property int $location_id
 * @property int $batch_id
 * @property int $quantity
 * @property string $source_type
 * @property int $source_id
 * @property string|null $source_reference
 * @property ReservationStatus $status
 * @property int|null $created_by
 * @property Carbon|null $released_at
 * @property int|null $released_by
 * @property string|null $release_reason
 * @property Carbon|null $consumed_at
 */
class StockReservation extends Model
{
    /**
     * @var list<string>
     */
    private const MUTABLE = ['status', 'released_at', 'released_by', 'release_reason', 'consumed_at', 'updated_at'];

    /**
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'status' => ReservationStatus::class,
            'released_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $reservation) {
            if (array_diff(array_keys($reservation->getDirty()), self::MUTABLE) !== []) {
                throw new LogicException('Stock reservations cannot be edited.');
            }

            if ($reservation->getOriginal('status') !== ReservationStatus::Active) {
                throw new LogicException('A reservation is released or consumed only once.');
            }
        });
        static::deleting(fn () => throw new LogicException('Stock reservations are never deleted.'));
    }
}
