<?php

namespace App\Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Immutable line of a sales order. line_total = quantity × unit_price − discount;
 * cost_total is the value the goods left stock with (historical COGS), and
 * unit_cost = cost_total ÷ quantity (display only). SKU and name are snapshots.
 * A COD line is saved without cost; its cost is written once, at dispatch.
 *
 * @property int $id
 * @property int $sales_order_id
 * @property int $line_no
 * @property int $variant_id
 * @property string $sku
 * @property string $name
 * @property int $quantity
 * @property string $unit_price
 * @property string $discount
 * @property string $line_total
 * @property string|null $unit_cost
 * @property string|null $cost_total
 */
class SalesItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'unit_cost' => 'decimal:4',
            'cost_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $item) {
            $settingCostOnce = array_diff(array_keys($item->getDirty()), ['unit_cost', 'cost_total', 'updated_at']) === []
                && $item->getOriginal('cost_total') === null;

            if (! $settingCostOnce) {
                throw new LogicException('Sales lines are immutable.');
            }
        });
        static::deleting(fn () => throw new LogicException('Sales lines are immutable.'));
    }
}
