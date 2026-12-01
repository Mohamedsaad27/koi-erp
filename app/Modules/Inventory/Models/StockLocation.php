<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Inventory\Enums\LocationType;
use App\Shared\Audit\HasAuditSnapshot;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * @property int $id
 * @property string $name
 * @property LocationType $type
 * @property int|null $supplier_id
 * @property bool $is_system
 * @property RecordStatus $status
 */
class StockLocation extends Model implements HasAuditSnapshot
{
    /**
     * Type, supplier and system flag are set only on creation by Inventory.
     *
     * @var list<string>
     */
    protected $fillable = ['name'];

    protected function casts(): array
    {
        return [
            'type' => LocationType::class,
            'is_system' => 'boolean',
            'status' => RecordStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $location) {
            if ($location->isDirty(['type', 'supplier_id', 'is_system'])) {
                throw new LogicException('Location type and supplier are fixed after creation.');
            }
        });
        static::deleting(fn () => throw new LogicException('Stock locations are archived, never deleted.'));
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    public function auditSnapshot(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type?->value,
            'supplier_id' => $this->supplier_id,
            'is_system' => $this->is_system,
            'status' => $this->status?->value,
        ];
    }
}
