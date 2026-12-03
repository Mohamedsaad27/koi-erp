<?php

namespace App\Modules\Sales\Models;

use App\Modules\Access\Models\User;
use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Money\Decimal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Sales order.
 *
 * - Wholesale (4A): one-step cash sale, completed at save. Its document data
 *   never changes afterwards; the only later change is the cancellation.
 * - Website COD (4B): entered as pending, then confirmed, reserved and later
 *   shipped. Document data (customer, lines, prices, totals) never changes; only
 *   the order/fulfillment state and its timestamps move, through Sales actions
 *   that also append to sales_order_events. At dispatch the courier snapshot,
 *   cost and transit journal are set once; at delivery the sale date and the
 *   revenue journal; when failed goods come back, the return journal. A
 *   cancelled or delivery-failed order never changes.
 * - Returns (4C): a sold order (wholesale completed, or COD delivered) may get
 *   sales returns; its status then moves to partially_returned / returned. That
 *   status is the only order change a return makes.
 *
 * @property int $id
 * @property string $number
 * @property SalesChannel $channel
 * @property int $customer_id
 * @property string $customer_name
 * @property Carbon $order_date
 * @property string|null $customer_phone
 * @property string|null $delivery_address
 * @property Carbon|null $sale_date
 * @property int|null $financial_account_id
 * @property int $location_id
 * @property int|null $courier_id
 * @property string|null $courier_name
 * @property Carbon|null $dispatched_on
 * @property int|null $dispatch_journal_id
 * @property int|null $return_journal_id
 * @property string $currency
 * @property string $total
 * @property string $cost_total
 * @property string $shipping_fee
 * @property SalesOrderStatus $status
 * @property FulfillmentStatus|null $fulfillment_status
 * @property string|null $notes
 * @property string $operation_key
 * @property int|null $journal_entry_id
 * @property int|null $created_by
 * @property Carbon|null $posted_at
 * @property Carbon|null $confirmed_at
 * @property int|null $confirmed_by
 * @property Carbon|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string|null $cancellation_reason
 * @property int|null $cancellation_journal_id
 * @property-read Collection<int, SalesItem> $items
 * @property-read Collection<int, SalesOrderEvent> $events
 * @property-read Collection<int, SalesReturn> $returns
 */
class SalesOrder extends Model implements HasAuditSnapshot
{
    /**
     * Wholesale fields that may change after creation: the journal link (set
     * once, in the posting transaction) and the cancellation.
     *
     * @var list<string>
     */
    private const WHOLESALE_MUTABLE = [
        'journal_entry_id', 'cost_total', 'status', 'cancelled_at', 'cancelled_by',
        'cancellation_reason', 'cancellation_journal_id', 'updated_at',
    ];

    /**
     * COD order fields that may change after creation: order and fulfillment
     * state, and the dispatch/delivery facts (each set once).
     *
     * @var list<string>
     */
    private const WEBSITE_MUTABLE = [
        'status', 'fulfillment_status', 'confirmed_at', 'confirmed_by',
        'cancelled_at', 'cancelled_by', 'cancellation_reason', 'updated_at',
        'courier_id', 'courier_name', 'dispatched_on', 'dispatch_journal_id', 'cost_total',
        'sale_date', 'posted_at', 'journal_entry_id', 'return_journal_id',
    ];

    /**
     * Facts written once: a later change of any of them is refused.
     *
     * @var list<string>
     */
    private const SET_ONCE = [
        'courier_id', 'courier_name', 'dispatched_on', 'dispatch_journal_id',
        'sale_date', 'posted_at', 'return_journal_id',
    ];

    /**
     * Created only by RecordCashSale.
     *
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'channel' => SalesChannel::class,
            'order_date' => 'date',
            'sale_date' => 'date',
            'dispatched_on' => 'date',
            'total' => 'decimal:2',
            'cost_total' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'status' => SalesOrderStatus::class,
            'fulfillment_status' => FulfillmentStatus::class,
            'posted_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $order) {
            $mutable = $order->channel === SalesChannel::Website ? self::WEBSITE_MUTABLE : self::WHOLESALE_MUTABLE;

            if (array_diff(array_keys($order->getDirty()), $mutable) !== []) {
                throw new LogicException('Sales order document data cannot be edited.');
            }

            if ($order->getOriginal('status')?->isClosed()) {
                throw new LogicException('A cancelled or delivery-failed sales order never changes.');
            }

            if ($order->channel === SalesChannel::Website) {
                foreach (self::SET_ONCE as $field) {
                    if ($order->isDirty($field) && $order->getOriginal($field) !== null) {
                        throw new LogicException("Sales order {$field} is set once.");
                    }
                }
            }

            // Journal link and cost are set once, in the posting transaction, before the journal exists.
            if ($order->isDirty(['journal_entry_id', 'cost_total']) && $order->getOriginal('journal_entry_id') !== null) {
                throw new LogicException('The sale journal link and cost are set once.');
            }
        });
        static::deleting(fn () => throw new LogicException('Sales orders are never deleted.'));
    }

    /**
     * @return HasMany<SalesItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SalesItem::class)->orderBy('line_no');
    }

    /**
     * @return HasMany<SalesOrderEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(SalesOrderEvent::class)->orderBy('id');
    }

    /**
     * @return HasMany<SalesReturn, $this>
     */
    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isCompleted(): bool
    {
        return $this->status === SalesOrderStatus::Completed;
    }

    /**
     * Goods reached the customer (wholesale sale, or COD delivered) and not every
     * unit has come back yet.
     */
    public function isReturnable(): bool
    {
        return in_array($this->status, [SalesOrderStatus::Completed, SalesOrderStatus::PartiallyReturned], true)
            && ($this->channel === SalesChannel::Wholesale || $this->fulfillment_status === FulfillmentStatus::Delivered);
    }

    public function isCancelled(): bool
    {
        return $this->status === SalesOrderStatus::Cancelled;
    }

    public function isClosed(): bool
    {
        return $this->status->isClosed();
    }

    /**
     * Grand total minus shipping charge: the value of the goods.
     */
    public function itemsTotal(): string
    {
        return Decimal::money(Decimal::of($this->total)->minus(Decimal::of($this->shipping_fee ?? '0')));
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'number' => $this->number,
            'channel' => $this->channel?->value,
            'customer_id' => $this->customer_id,
            'order_date' => $this->order_date?->toDateString(),
            'sale_date' => $this->sale_date?->toDateString(),
            'financial_account_id' => $this->financial_account_id,
            'location_id' => $this->location_id,
            'total' => $this->total,
            'shipping_fee' => $this->shipping_fee,
            'cost_total' => $this->cost_total,
            'status' => $this->status?->value,
            'fulfillment_status' => $this->fulfillment_status?->value,
            'journal_entry_id' => $this->journal_entry_id,
            'courier_id' => $this->courier_id,
            'dispatched_on' => $this->dispatched_on?->toDateString(),
            'dispatch_journal_id' => $this->dispatch_journal_id,
            'return_journal_id' => $this->return_journal_id,
            'cancellation_journal_id' => $this->cancellation_journal_id,
        ];
    }
}
