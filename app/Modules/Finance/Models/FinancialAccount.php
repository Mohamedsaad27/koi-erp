<?php

namespace App\Modules\Finance\Models;

use App\Modules\Finance\Enums\FinancialAccountType;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Treasury account (cash, bank, wallet) owning exactly one ledger account.
 *
 * @property int $id
 * @property string $name
 * @property FinancialAccountType $type
 * @property int $chart_account_id
 * @property RecordStatus $status
 * @property-read ChartAccount $chartAccount
 */
class FinancialAccount extends Model
{
    /**
     * Type, ledger account and status are set only by Finance actions.
     *
     * @var list<string>
     */
    protected $fillable = ['name'];

    protected function casts(): array
    {
        return [
            'type' => FinancialAccountType::class,
            'status' => RecordStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Financial accounts are archived, never deleted.'));
    }

    /**
     * @return BelongsTo<ChartAccount, $this>
     */
    public function chartAccount(): BelongsTo
    {
        return $this->belongsTo(ChartAccount::class, 'chart_account_id');
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    /**
     * @return array<string, mixed>
     */
    public function auditSnapshot(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type?->value,
            'chart_account_id' => $this->chart_account_id,
            'status' => $this->status?->value,
        ];
    }
}
