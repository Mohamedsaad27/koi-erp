<?php

namespace App\Modules\Sales\Models;

use App\Modules\Access\Models\User;
use App\Shared\Audit\HasAuditSnapshot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One payment of a refund to the customer from a treasury account (Phase 4C).
 * Immutable apart from its journal link, set once in the same transaction.
 *
 * @property int $id
 * @property string $number
 * @property int $sales_return_id
 * @property int $sales_order_id
 * @property int $customer_id
 * @property Carbon $refund_date
 * @property int $financial_account_id
 * @property string $amount
 * @property string|null $notes
 * @property string $operation_key
 * @property int|null $journal_entry_id
 * @property int|null $created_by
 * @property Carbon $created_at
 */
class SalesRefund extends Model implements HasAuditSnapshot
{
    /**
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'refund_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $refund) {
            $dirty = array_diff(array_keys($refund->getDirty()), ['updated_at']);

            if ($dirty !== ['journal_entry_id'] || $refund->getOriginal('journal_entry_id') !== null) {
                throw new LogicException('Refunds are immutable.');
            }
        });
        static::deleting(fn () => throw new LogicException('Refunds are never deleted.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'number' => $this->number,
            'sales_return_id' => $this->sales_return_id,
            'refund_date' => $this->refund_date?->toDateString(),
            'financial_account_id' => $this->financial_account_id,
            'amount' => $this->amount,
            'journal_entry_id' => $this->journal_entry_id,
        ];
    }
}
