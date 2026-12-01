<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Journal line, written once together with its posted entry. Amounts are decimal strings.
 *
 * @property int $id
 * @property int $journal_entry_id
 * @property int $line_no
 * @property int $account_id
 * @property string $debit
 * @property string $credit
 * @property int|null $supplier_id
 * @property int|null $courier_id
 * @property int|null $customer_id
 * @property int|null $order_id
 * @property string|null $description
 */
class JournalLine extends Model
{
    public const UPDATED_AT = null;

    /**
     * No mass assignment: PostJournal sets every attribute explicitly.
     *
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Integrity guard (defense in depth): lines are written once with their posted entry.
        static::updating(fn () => throw new LogicException('Journal lines are immutable.'));
        static::deleting(fn () => throw new LogicException('Journal lines cannot be deleted.'));
    }

    /**
     * @return BelongsTo<JournalEntry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    /**
     * @return BelongsTo<ChartAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(ChartAccount::class, 'account_id');
    }
}
