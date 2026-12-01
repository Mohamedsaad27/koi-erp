<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Brand;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use Illuminate\Support\Facades\DB;

/**
 * Creates a brand or renames an existing one (name unique in the database).
 */
class SaveBrand
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(?Brand $brand, string $name): Brand
    {
        return DB::transaction(function () use ($brand, $name) {
            $before = $brand?->auditSnapshot() ?? [];
            $brand ??= tap(new Brand, fn (Brand $new) => $new->status = RecordStatus::Active);

            $brand->name = $name;
            $brand->save();

            $this->audit->handle($before === [] ? 'brand.created' : 'brand.updated', $brand, before: $before, after: $brand->auditSnapshot());

            return $brand;
        });
    }
}
