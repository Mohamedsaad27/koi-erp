<?php

namespace App\Modules\Shipping\Models;

use App\Modules\Access\Models\User;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Shared\Audit\HasAuditSnapshot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One COD order handed to a courier (whole order). Created only by
 * DispatchShipment; afterwards only the outcome fields change, through
 * RecordShipmentOutcome. Never deleted.
 *
 * @property int $id
 * @property string $number
 * @property int $sales_order_id
 * @property string $order_number
 * @property int $courier_id
 * @property string|null $tracking_number
 * @property ShipmentStatus $status
 * @property string $expected_cod
 * @property Carbon $dispatched_on
 * @property int|null $dispatched_by
 * @property Carbon|null $delivered_on
 * @property Carbon|null $delivered_at
 * @property int|null $delivered_by
 * @property Carbon|null $failed_at
 * @property int|null $failed_by
 * @property string|null $failure_reason
 * @property Carbon|null $returned_at
 * @property int|null $returned_by
 * @property string $operation_key
 * @property Carbon $created_at
 */
class Shipment extends Model implements HasAuditSnapshot
{
    /**
     * @var list<string>
     */
    private const MUTABLE = [
        'status', 'delivered_on', 'delivered_at', 'delivered_by', 'failed_at', 'failed_by',
        'failure_reason', 'returned_at', 'returned_by', 'updated_at',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'expected_cod' => 'decimal:2',
            'dispatched_on' => 'date',
            'delivered_on' => 'date',
            'delivered_at' => 'datetime',
            'failed_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $shipment) {
            if (array_diff(array_keys($shipment->getDirty()), self::MUTABLE) !== []) {
                throw new LogicException('Shipment document data cannot be edited.');
            }

            $closed = [ShipmentStatus::Delivered, ShipmentStatus::Returned];

            if (in_array($shipment->getOriginal('status'), $closed, true)) {
                throw new LogicException('A delivered or returned shipment never changes.');
            }
        });
        static::deleting(fn () => throw new LogicException('Shipments are never deleted.'));
    }

    /**
     * @return BelongsTo<Courier, $this>
     */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'number' => $this->number,
            'sales_order_id' => $this->sales_order_id,
            'courier_id' => $this->courier_id,
            'status' => $this->status?->value,
            'expected_cod' => $this->expected_cod,
            'dispatched_on' => $this->dispatched_on?->toDateString(),
            'delivered_on' => $this->delivered_on?->toDateString(),
        ];
    }
}
