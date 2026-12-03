<?php

namespace App\Modules\Purchasing\Models;

use App\Modules\Access\Models\User;
use App\Modules\Purchasing\Enums\PurchaseInvoiceStatus;
use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Money\Decimal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Posted cash purchase invoice. Its document data never changes after posting;
 * the only later change is the owner's cancellation (status and cancellation
 * fields), done by CancelCashPurchase.
 *
 * @property int $id
 * @property string $number
 * @property int $supplier_id
 * @property string $supplier_reference
 * @property Carbon $invoice_date
 * @property int $financial_account_id
 * @property int $location_id
 * @property string $currency
 * @property string $total Goods total: the value received into stock.
 * @property string $shipping_cost Shipping paid with the invoice (expense 6130), 0 when none.
 * @property PurchaseInvoiceStatus $status
 * @property string|null $notes
 * @property string $operation_key
 * @property int|null $journal_entry_id
 * @property int|null $created_by
 * @property Carbon|null $posted_at
 * @property Carbon|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string|null $cancellation_reason
 * @property int|null $cancellation_journal_id
 * @property-read Collection<int, PurchaseItem> $items
 */
class PurchaseInvoice extends Model implements HasAuditSnapshot
{
    /**
     * Fields that may change after creation: the journal link (set once, in the
     * posting transaction) and the cancellation.
     *
     * @var list<string>
     */
    private const MUTABLE = [
        'journal_entry_id', 'status', 'cancelled_at', 'cancelled_by',
        'cancellation_reason', 'cancellation_journal_id', 'updated_at',
    ];

    /**
     * Created only by RecordCashPurchase.
     *
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'total' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'status' => PurchaseInvoiceStatus::class,
            'posted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $invoice) {
            if (array_diff(array_keys($invoice->getDirty()), self::MUTABLE) !== []) {
                throw new LogicException('Posted purchase invoices cannot be edited.');
            }

            if ($invoice->isDirty('journal_entry_id') && $invoice->getOriginal('journal_entry_id') !== null) {
                throw new LogicException('The purchase journal link is set once.');
            }
        });
        static::deleting(fn () => throw new LogicException('Purchase invoices are never deleted.'));
    }

    /**
     * @return HasMany<PurchaseItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class)->orderBy('line_no');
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

    /**
     * What was paid from the treasury account: goods total plus shipping.
     */
    public function paidTotal(): string
    {
        return Decimal::money(Decimal::of($this->total)->plus($this->shipping_cost ?? '0'));
    }

    public function isPosted(): bool
    {
        return $this->status === PurchaseInvoiceStatus::Posted;
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'number' => $this->number,
            'supplier_id' => $this->supplier_id,
            'supplier_reference' => $this->supplier_reference,
            'invoice_date' => $this->invoice_date?->toDateString(),
            'financial_account_id' => $this->financial_account_id,
            'location_id' => $this->location_id,
            'total' => $this->total,
            'shipping_cost' => $this->shipping_cost,
            'status' => $this->status?->value,
            'journal_entry_id' => $this->journal_entry_id,
            'cancellation_journal_id' => $this->cancellation_journal_id,
        ];
    }
}
