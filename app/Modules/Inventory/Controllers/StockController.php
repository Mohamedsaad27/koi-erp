<?php

namespace App\Modules\Inventory\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Inventory\Models\CostPool;
use App\Modules\Inventory\Models\StockMovement;
use App\Shared\Money\Decimal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Read-only owned-stock views: quantity, moving-average cost and value per SKU,
 * and the movement history of one SKU. Stock changes only through actions.
 */
class StockController extends Controller
{
    public function index(Request $request, FindVariant $variants): View
    {
        Gate::authorize('view-stock');

        // Whitelisted filter: exact SKU search.
        $search = Str::limit(trim((string) $request->query('q', '')), 30, '');
        $variantId = $search !== '' ? $variants->idForSku($search) : null;

        $pools = CostPool::query()
            ->select(['id', 'variant_id', 'active_qty', 'active_value', 'average_cost'])
            ->when($search !== '', fn ($query) => $query->where('variant_id', $variantId ?? 0))
            ->orderByDesc('active_qty')
            ->orderBy('variant_id')
            ->paginate(25)
            ->withQueryString();

        $totals = CostPool::query()->selectRaw('COALESCE(SUM(active_qty), 0) as qty, COALESCE(SUM(active_value), 0) as value')->first();

        return view('inventory::stock.index', [
            'pools' => $pools,
            'variants' => $variants->byIds($pools->pluck('variant_id')->all()),
            'totalQty' => (int) $totals->qty,
            'totalValue' => Decimal::money((string) $totals->value),
            'search' => $search,
            'filtered' => $search !== '',
        ]);
    }

    public function show(int $variant, FindVariant $variants): View
    {
        Gate::authorize('view-stock');

        $snapshot = $variants->byId($variant);
        abort_if($snapshot === null, 404);

        $pool = CostPool::query()->where('variant_id', $variant)->first();

        $movements = StockMovement::query()
            ->where('variant_id', $variant)
            ->with('actor:id,name')
            ->orderByDesc('id')
            ->paginate(25);

        return view('inventory::stock.show', [
            'variant' => $snapshot,
            'pool' => $pool,
            'movements' => $movements,
        ]);
    }
}
