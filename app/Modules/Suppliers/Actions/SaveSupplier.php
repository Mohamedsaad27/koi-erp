<?php

namespace App\Modules\Suppliers\Actions;

use App\Modules\Suppliers\Models\Supplier;
use App\Shared\Audit\RecordAudit;
use App\Shared\Enums\RecordStatus;
use Illuminate\Support\Facades\DB;

class SaveSupplier
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(?Supplier $supplier, string $name, ?string $phone, ?string $address): Supplier
    {
        return DB::transaction(function () use ($supplier, $name, $phone, $address) {
            $before = $supplier?->auditSnapshot() ?? [];
            $supplier ??= tap(new Supplier, fn (Supplier $new) => $new->status = RecordStatus::Active);

            $supplier->fill(['name' => $name, 'phone' => $phone, 'address' => $address]);
            $supplier->save();

            $this->audit->handle($before === [] ? 'supplier.created' : 'supplier.updated', $supplier, before: $before, after: $supplier->auditSnapshot());

            return $supplier;
        });
    }
}
