<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Company-wide moving weighted average of one variant (AR-VAL-01..03).
 * Quantity and value are tracked separately; average_cost is derived from them.
 *
 * @property int $id
 * @property int $variant_id
 * @property int $active_qty
 * @property string $active_value
 * @property string $average_cost
 */
class CostPool extends Model
{
    protected $table = 'inventory_cost_pools';

    /**
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'active_qty' => 'integer',
            'active_value' => 'decimal:4',
            'average_cost' => 'decimal:4',
        ];
    }
}
