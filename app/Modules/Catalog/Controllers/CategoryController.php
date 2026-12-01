<?php

namespace App\Modules\Catalog\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\SaveCategory;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Requests\SaveCategoryRequest;
use App\Shared\Actions\ChangeRecordStatus;
use App\Shared\Enums\RecordStatus;
use App\Shared\Requests\RecordStatusRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Categories are bounded reference data shown as a two-level tree.
     */
    public function index(): View
    {
        Gate::authorize('viewAny', Category::class);

        $mainCategories = Category::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->withCount('products')->orderBy('name')])
            ->withCount('products')
            ->orderBy('name')
            ->limit(500)
            ->get();

        return view('catalog::categories.index', ['mainCategories' => $mainCategories]);
    }

    public function create(): View
    {
        Gate::authorize('create', Category::class);

        return view('catalog::categories.form', ['category' => null, 'parents' => $this->parentOptions(null)]);
    }

    public function store(SaveCategoryRequest $request, SaveCategory $saveCategory): RedirectResponse
    {
        $saveCategory->handle(null, $request->validated('name'), $this->parentId($request));

        return redirect()->route('catalog.categories.index')->with('status', __('catalog::categories.messages.created'));
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('catalog::categories.form', [
            'category' => $category,
            'parents' => $this->parentOptions($category),
            'hasChildren' => $category->children()->exists(),
        ]);
    }

    public function update(SaveCategoryRequest $request, Category $category, SaveCategory $saveCategory): RedirectResponse
    {
        $saveCategory->handle($category, $request->validated('name'), $this->parentId($request));

        return redirect()->route('catalog.categories.edit', $category)->with('status', __('catalog::categories.messages.updated'));
    }

    public function archive(RecordStatusRequest $request, Category $category, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $category);
        $changeStatus->handle($category, RecordStatus::Archived, 'category', $request->validated('reason'));

        return redirect()->route('catalog.categories.edit', $category)->with('status', __('ui.record_status.archived_message'));
    }

    public function restore(RecordStatusRequest $request, Category $category, ChangeRecordStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('changeStatus', $category);
        $changeStatus->handle($category, RecordStatus::Active, 'category', $request->validated('reason'));

        return redirect()->route('catalog.categories.edit', $category)->with('status', __('ui.record_status.restored_message'));
    }

    private function parentId(SaveCategoryRequest $request): ?int
    {
        $parentId = $request->validated('parent_id');

        return $parentId === null ? null : (int) $parentId;
    }

    /**
     * Main categories that can be a parent (never the category itself).
     *
     * @return array<int|string, string>
     */
    private function parentOptions(?Category $category): array
    {
        return ['' => __('catalog::categories.no_parent')] + Category::query()
            ->whereNull('parent_id')
            ->where(fn ($query) => $query->where('status', RecordStatus::Active->value)->when($category?->parent_id, fn ($q) => $q->orWhere('id', $category->parent_id)))
            ->when($category, fn ($query) => $query->whereKeyNot($category->id))
            ->orderBy('name')
            ->limit(500)
            ->pluck('name', 'id')
            ->all();
    }
}
