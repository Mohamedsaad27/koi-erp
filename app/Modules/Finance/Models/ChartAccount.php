<?php

namespace App\Modules\Finance\Models;

use App\Modules\Finance\Enums\AccountType;
use App\Modules\Finance\Enums\NormalBalance;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * @property int $id
 * @property string $code
 * @property string $name_ar
 * @property AccountType $type
 * @property NormalBalance $normal_balance
 * @property int|null $parent_id
 * @property bool $posting_allowed
 * @property bool $is_system
 * @property RecordStatus $status
 */
class ChartAccount extends Model
{
    protected $table = 'chart_of_accounts';

    /**
     * Written only by Finance actions and the reference seeder.
     *
     * @var list<string>
     */
    protected $fillable = ['code', 'name_ar', 'type', 'normal_balance', 'parent_id', 'posting_allowed', 'is_system', 'status'];

    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'normal_balance' => NormalBalance::class,
            'posting_allowed' => 'boolean',
            'is_system' => 'boolean',
            'status' => RecordStatus::class,
        ];
    }

    protected static function booted(): void
    {
        // Integrity guard (defense in depth): code and type are fixed once the account carries postings.
        static::updating(function (self $account) {
            if ($account->isDirty(['code', 'type']) && $account->lines()->exists()) {
                throw new LogicException('Account code and type cannot change after posting.');
            }
        });
        static::deleting(fn () => throw new LogicException('Chart accounts are archived, never deleted.'));
    }

    /**
     * @return BelongsTo<ChartAccount, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<JournalLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class, 'account_id');
    }

    /**
     * @return HasOne<FinancialAccount, $this>
     */
    public function financialAccount(): HasOne
    {
        return $this->hasOne(FinancialAccount::class, 'chart_account_id');
    }

    public function isPostable(): bool
    {
        return $this->posting_allowed && $this->status === RecordStatus::Active;
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'code' => $this->code,
            'name_ar' => $this->name_ar,
            'type' => $this->type?->value,
            'posting_allowed' => $this->posting_allowed,
            'status' => $this->status?->value,
        ];
    }
}
