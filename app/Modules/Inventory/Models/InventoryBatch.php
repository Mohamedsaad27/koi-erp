<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Physical batch of one variant at one location. While batch/expiry tracking is
 * deferred every balance uses the default batch (batch_key "default").
 *
 * @property int $id
 * @property int $variant_id
 * @property int $location_id
 * @property string $batch_key
 * @property string|null $lot_number
 * @property Carbon|null $expiry_date
 */
class InventoryBatch extends Model
{
    public const DEFAULT_KEY = 'default';

    /**
     * Created only by Inventory actions.
     *
     * @var list<string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
        ];
    }
}
