<?php

namespace App\Modules\Purchasing\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Immutable line of a cash purchase invoice. line_total = quantity × unit_price
 * − discount; unit_cost = line_total ÷ quantity (four decimals, display only:
 * stock value uses line_total exactly).
 *
 * @property int $id
 * @property int $purchase_invoice_id
 * @property int $line_no
 * @property int $variant_id
 * @property int $quantity
 * @property string $unit_price
 * @property string $discount
 * @property string $line_total
 * @property string $unit_cost
 */
class PurchaseItem extends Model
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
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Purchase lines are immutable.'));
        static::deleting(fn () => throw new LogicException('Purchase lines are immutable.'));
    }
}
