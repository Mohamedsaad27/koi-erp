<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Category;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a category. The tree is at most two levels deep: a parent
 * must be a main category, and a category that has sub-categories stays main.
 * Names are unique within the same parent.
 */
class SaveCategory
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(?Category $category, string $name, ?int $parentId): Category
    {
        return DB::transaction(function () use ($category, $name, $parentId) {
            if ($parentId !== null) {
                $parent = Category::query()->lockForUpdate()->find($parentId);

                if ($parent === null || $parent->parent_id !== null) {
                    $this->reject('depth');
                }

                if ($category !== null && ($parent->id === $category->id || $category->children()->exists())) {
                    $this->reject('depth');
                }
            }

            $duplicate = Category::query()
                ->where('name', $name)
                ->where('parent_id', $parentId)
                ->when($category, fn ($query) => $query->whereKeyNot($category->id))
                ->exists();

            if ($duplicate) {
                $this->reject('duplicate_name');
            }

            $before = $category?->auditSnapshot() ?? [];
            $category ??= tap(new Category, fn (Category $new) => $new->status = RecordStatus::Active);

            $category->name = $name;
            $category->parent_id = $parentId;
            $category->save();

            $this->audit->handle($before === [] ? 'category.created' : 'category.updated', $category, before: $before, after: $category->auditSnapshot());

            return $category;
        });
    }

    private function reject(string $key): never
    {
        throw new BusinessRuleException(__('catalog::categories.errors.'.$key), 'CATEGORY_'.strtoupper($key));
    }
}
