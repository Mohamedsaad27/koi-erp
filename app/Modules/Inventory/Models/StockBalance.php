<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Transactional projection of stock movements per variant, location and batch.
 * Changed only by Inventory actions under row lock; never edited by hand.
 *
 * @property int $id
 * @property int $variant_id
 * @property int $location_id
 * @property int $batch_id
 * @property int $on_hand
 * @property int $reserved
 */
class StockBalance extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'on_hand' => 'integer',
            'reserved' => 'integer',
        ];
    }
}
