<?php

namespace App\Modules\Catalog\Requests;

use App\Modules\Catalog\Models\Product;
use App\Shared\Enums\RecordStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Create: product fields plus the first variant. Update: product fields only.
 * Brand and category must be active, except the ones the product already uses.
 */
class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->product();

        return $product
            ? $this->user()->can('update', $product)
            : $this->user()->can('create', Product::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $product = $this->product();

        $rules = [
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'brand_id' => ['required', 'integer', $this->activeOrCurrent('brands', $product?->brand_id)],
            'category_id' => ['required', 'integer', $this->activeOrCurrent('categories', $product?->category_id)],
        ];

        return $product ? $rules : $rules + VariantRules::rules();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('catalog::products.fields.name'),
            'description' => __('catalog::products.fields.description'),
            'brand_id' => __('catalog::products.fields.brand'),
            'category_id' => __('catalog::products.fields.category'),
        ] + VariantRules::attributes();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return VariantRules::messages();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);

        if (! $this->product()) {
            $this->merge(VariantRules::prepare($this->all()));
        }
    }

    private function product(): ?Product
    {
        $product = $this->route('product');

        return $product instanceof Product ? $product : null;
    }

    private function activeOrCurrent(string $table, ?int $currentId): Exists
    {
        return Rule::exists($table, 'id')->where(function ($query) use ($currentId) {
            $query->where('status', RecordStatus::Active->value);

            if ($currentId !== null) {
                $query->orWhere('id', $currentId);
            }
        });
    }
}
