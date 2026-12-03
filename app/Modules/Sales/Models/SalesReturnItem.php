<?php

namespace App\Modules\Sales\Models;

use App\Modules\Sales\Enums\ReturnCondition;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Immutable line of a sales return: units of one original sales line in one
 * condition. amount is their share of the line's net price and cost_total their
 * share of the line's historical cost (the last return of a line takes the
 * remainder). SKU and name are snapshots.
 *
 * @property int $id
 * @property int $sales_return_id
 * @property int $sales_item_id
 * @property int $variant_id
 * @property string $sku
 * @property string $name
 * @property ReturnCondition $condition
 * @property int $quantity
 * @property string $amount
 * @property string $unit_cost
 * @property string $cost_total
 * @property string|null $damage_reason
 */
class SalesReturnItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'condition' => ReturnCondition::class,
            'quantity' => 'integer',
            'amount' => 'decimal:2',
            'unit_cost' => 'decimal:4',
            'cost_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Sales return lines are immutable.'));
        static::deleting(fn () => throw new LogicException('Sales return lines are immutable.'));
    }
}
