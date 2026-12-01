<?php

namespace App\Modules\Inventory\Requests;

use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Models\StockLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create: name, type (supplier/internal) and supplier for supplier locations.
 * Update: name only.
 */
class SaveStockLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->location();

        return $location
            ? $this->user()->can('update', $location)
            : $this->user()->can('create', StockLocation::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150', Rule::unique('stock_locations', 'name')->ignore($this->location()?->id)],
        ];

        if ($this->location()) {
            return $rules;
        }

        return $rules + [
            'type' => ['required', Rule::in(array_map(fn (LocationType $type) => $type->value, LocationType::creatable()))],
            'supplier_id' => ['nullable', 'required_if:type,'.LocationType::Supplier->value, 'prohibited_unless:type,'.LocationType::Supplier->value, 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('inventory::locations.fields.name'),
            'type' => __('inventory::locations.fields.type'),
            'supplier_id' => __('inventory::locations.fields.supplier'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'supplier_id.required_if' => __('inventory::locations.errors.supplier_required'),
            'supplier_id.prohibited_unless' => __('inventory::locations.errors.supplier_only_for_supplier_type'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'supplier_id' => $this->filled('supplier_id') ? $this->input('supplier_id') : null,
        ]);
    }

    private function location(): ?StockLocation
    {
        $location = $this->route('location');

        return $location instanceof StockLocation ? $location : null;
    }
}
