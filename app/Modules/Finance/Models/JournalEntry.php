<?php

namespace App\Modules\Finance\Models;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Enums\JournalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use LogicException;

/**
 * Journal header. Written only by PostJournal; posted entries are immutable
 * (AR-LED-04) and corrected by a linked reversal (AR-LED-05).
 *
 * @property int $id
 * @property string $number
 * @property string $source_type
 * @property int $source_id
 * @property string $posting_purpose
 * @property int $posting_version
 * @property Carbon $business_date
 * @property string $currency
 * @property JournalStatus $status
 * @property int|null $reversal_of_id
 * @property string|null $description
 * @property int|null $actor_id
 * @property Carbon|null $posted_at
 */
class JournalEntry extends Model
{
    /**
     * No mass assignment: PostJournal sets every attribute explicitly.
     *
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'status' => JournalStatus::class,
            'posted_at' => 'datetime',
            'source_id' => 'integer',
            'posting_version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Integrity guard (defense in depth): no code path edits or deletes posted journals.
        static::updating(function (self $entry) {
            if ($entry->getOriginal('status') === JournalStatus::Posted) {
                throw new LogicException('Posted journal entries are immutable; post a reversal instead.');
            }
        });
        static::deleting(function (self $entry) {
            if ($entry->getOriginal('status') === JournalStatus::Posted) {
                throw new LogicException('Posted journal entries cannot be deleted; post a reversal instead.');
            }
        });
    }

    /**
     * @return HasMany<JournalLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class)->orderBy('line_no');
    }

    /**
     * @return BelongsTo<JournalEntry, $this>
     */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    /**
     * @return HasOne<JournalEntry, $this>
     */
    public function reversedBy(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function isPosted(): bool
    {
        return $this->status === JournalStatus::Posted;
    }

    public function isReversal(): bool
    {
        return $this->reversal_of_id !== null;
    }

    public function sourceLabel(): string
    {
        $key = 'finance::journals.sources.'.$this->source_type;

        return Lang::has($key) ? __($key) : __('finance::journals.sources.other');
    }

    public function purposeLabel(): string
    {
        $key = 'finance::journals.purposes.'.$this->posting_purpose;

        return Lang::has($key) ? __($key) : __('finance::journals.purposes.other');
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'number' => $this->number,
            'source_type' => $this->source_type,
            'source_id' => $this->source_id,
            'posting_purpose' => $this->posting_purpose,
            'posting_version' => $this->posting_version,
            'business_date' => $this->business_date?->toDateString(),
            'status' => $this->status?->value,
            'reversal_of_id' => $this->reversal_of_id,
        ];
    }
}
