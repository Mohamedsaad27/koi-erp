<?php

namespace App\Modules\Sales\Models;

use App\Modules\Access\Models\User;
use App\Modules\Sales\Enums\ReturnSettlement;
use App\Modules\Sales\Enums\SalesChannel;
use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Money\Decimal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * A customer return of delivered goods, received and inspected in one step
 * (Phase 4C). Its document data never changes; only the journal link (set once,
 * in the recording transaction) and refunded_total (raised by each refund, never
 * above refund_due) move. It is never deleted.
 *
 * @property int $id
 * @property string $number
 * @property int $sales_order_id
 * @property string $order_number
 * @property SalesChannel $channel
 * @property int $customer_id
 * @property string $customer_name
 * @property Carbon $return_date
 * @property ReturnSettlement $settlement
 * @property int $location_id
 * @property string $currency
 * @property string $total
 * @property string $cost_total
 * @property string $restocked_cost
 * @property string $written_off_cost
 * @property string $refund_due
 * @property string $refunded_total
 * @property string $reason
 * @property string $operation_key
 * @property int|null $journal_entry_id
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property-read Collection<int, SalesReturnItem> $items
 * @property-read Collection<int, SalesRefund> $refunds
 * @property-read SalesOrder $order
 */
class SalesReturn extends Model implements HasAuditSnapshot
{
    /**
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'channel' => SalesChannel::class,
            'return_date' => 'date',
            'settlement' => ReturnSettlement::class,
            'total' => 'decimal:2',
            'cost_total' => 'decimal:2',
            'restocked_cost' => 'decimal:2',
            'written_off_cost' => 'decimal:2',
            'refund_due' => 'decimal:2',
            'refunded_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $return) {
            $dirty = array_diff(array_keys($return->getDirty()), ['updated_at']);

            if (array_diff($dirty, ['journal_entry_id', 'refunded_total']) !== []) {
                throw new LogicException('Sales return document data cannot be edited.');
            }

            if ($return->isDirty('journal_entry_id') && $return->getOriginal('journal_entry_id') !== null) {
                throw new LogicException('The return journal link is set once.');
            }

            if ($return->isDirty('refunded_total')) {
                $refunded = Decimal::of($return->refunded_total);

                if ($refunded->isLessThan(Decimal::of($return->getOriginal('refunded_total'))) || $refunded->isGreaterThan(Decimal::of($return->refund_due))) {
                    throw new LogicException('Refunded total only grows, up to the refund due.');
                }
            }
        });
        static::deleting(fn () => throw new LogicException('Sales returns are never deleted.'));
    }

    /**
     * @return HasMany<SalesReturnItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SalesReturnItem::class)->orderBy('id');
    }

    /**
     * @return HasMany<SalesRefund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(SalesRefund::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<SalesOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Refund still owed to the customer.
     */
    public function refundOutstanding(): string
    {
        return Decimal::money(Decimal::of($this->refund_due)->minus(Decimal::of($this->refunded_total)));
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'number' => $this->number,
            'sales_order_id' => $this->sales_order_id,
            'return_date' => $this->return_date?->toDateString(),
            'settlement' => $this->settlement?->value,
            'location_id' => $this->location_id,
            'total' => $this->total,
            'cost_total' => $this->cost_total,
            'restocked_cost' => $this->restocked_cost,
            'written_off_cost' => $this->written_off_cost,
            'refund_due' => $this->refund_due,
            'refunded_total' => $this->refunded_total,
            'journal_entry_id' => $this->journal_entry_id,
        ];
    }
}
