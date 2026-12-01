<?php

namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\Actions\UpdateProduct;
use App\Modules\Catalog\DTOs\VariantData;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Requests\SaveProductRequest;
use App\Shared\Actions\ChangeRecordStatus;
use App\Shared\Enums\RecordStatus;
use App\Shared\Requests\RecordStatusRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Product list: one row per SKU (variant), searchable by product name, SKU or barcode.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        // Whitelisted filters only.
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $brandId = filter_var($request->query('brand'), FILTER_VALIDATE_INT) ?: null;
        $categoryId = filter_var($request->query('category'), FILTER_VALIDATE_INT) ?: null;
        $status = RecordStatus::tryFrom((string) $request->query('status', ''));

        $variants = ProductVariant::query()
            ->select(['id', 'product_id', 'sku', 'barcode', 'variant_name', 'retail_price', 'wholesale_price', 'status'])
            ->with(['product:id,name,brand_id,category_id,status', 'product.brand:id,name', 'product.category:id,name,parent_id', 'product.category.parent:id,name'])
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $q) => $q
                    ->where('sku', 'like', $like)
                    ->orWhere('barcode', 'like', $like)
                    ->orWhere('variant_name', 'like', $like)
                    ->orWhereHas('product', fn (Builder $product) => $product->where('name', 'like', $like)));
            })
            ->when($brandId, fn (Builder $query) => $query->whereHas('product', fn (Builder $product) => $product->where('brand_id', $brandId)))
            ->when($categoryId, fn (Builder $query) => $query->whereHas('product', fn (Builder $product) => $product
                ->where(fn (Builder $inCategory) => $inCategory
                    ->where('category_id', $categoryId)
                    ->orWhereIn('category_id', Category::query()->select('id')->where('parent_id', $categoryId)))))
            ->when($status, fn (Builder $query) => $query->where('status', $status->value))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('catalog::products.index', [
            'variants' => $variants,
            'search' => $search,
            'brandId' => $brandId,
            'categoryId' => $categoryId,
            'status' => $status,
            'brands' => Brand::query()->orderBy('name')->limit(500)->pluck('name', 'id'),
            'categories' => $this->categoryOptions(),
            'statuses' => RecordStatus::cases(),
            'filtered' => $search !== '' || $brandId || $categoryId || $status,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('catalog::products.create', [
            'brands' => $this->brandOptions(),
            'categories' => $this->categoryOptions(activeOnly: true),
        ]);
    }

    public function store(SaveProductRequest $request, CreateProduct $createProduct): RedirectResponse
    {
        $product = $createProduct->handle(
            (int) $request->validated('brand_id'),
            (int) $request->validated('category_id'),
            $request->validated('name'),
            $request->validated('description'),
            VariantData::fromValidated($request->validated()),
        );

        return redirect()->route('catalog.products.edit', $product)
            ->with('status', __('catalog::products.messages.created', ['sku' => $product->variants->first()->sku]));
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        return view('catalog::products.edit', [
            'product' => $product->load(['variants', 'brand:id,name', 'category:id,name,parent_id']),
            'brands' => $this->brandOptions($product->brand_id),
            'categories' => $this->categoryOptions(activeOnly: true, includeId: $product->category_id),
        ]);
    }

    public function update(SaveProductRequest $request, Product $product, UpdateProduct $updateProduct): RedirectResponse
    {
        $updateProduct->handle(
            $product,
            (int) $request->validated('brand_id'),
            (int) $request->validated('category_id'),
            $request->validated('name'),
            $request->validated('description'),
        );

        return redirect()->route('catalog.products.edit', $product)->with('status', __('catalog::products.messages.updated'));
    }

    public function archive(RecordStatusRequest $request, Product $product, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $product);
        $changeStatus->handle($product, RecordStatus::Archived, 'product', $request->validated('reason'));

        return redirect()->route('catalog.products.edit', $product)->with('status', __('ui.record_status.archived_message'));
    }

    public function restore(RecordStatusRequest $request, Product $product, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $product);
        $changeStatus->handle($product, RecordStatus::Active, 'product', $request->validated('reason'));

        return redirect()->route('catalog.products.edit', $product)->with('status', __('ui.record_status.restored_message'));
    }

    /**
     * @return array<int|string, string>
     */
    private function brandOptions(?int $includeId = null): array
    {
        return Brand::query()
            ->where(fn (Builder $query) => $query->where('status', RecordStatus::Active->value)->when($includeId, fn (Builder $q) => $q->orWhere('id', $includeId)))
            ->orderBy('name')
            ->limit(500)
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Categories as "Parent / Child" labels, ordered by path.
     *
     * @return array<int|string, string>
     */
    private function categoryOptions(bool $activeOnly = false, ?int $includeId = null): array
    {
        return Category::query()
            ->with('parent:id,name')
            ->when($activeOnly, fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where('status', RecordStatus::Active->value)
                ->when($includeId, fn (Builder $inner) => $inner->orWhere('id', $includeId))))
            ->limit(1000)
            ->get()
            ->mapWithKeys(fn (Category $category) => [$category->id => $category->path()])
            ->sort()
            ->all();
    }
}
