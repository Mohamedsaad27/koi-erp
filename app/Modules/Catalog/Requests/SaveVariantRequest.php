<?php

namespace App\Modules\Catalog\Requests;

use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The SKU is never accepted from input; it is generated on creation.
 */
class SaveVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $variant = $this->route('variant');

        return $variant instanceof ProductVariant
            ? $this->user()->can('update', $variant)
            : $this->user()->can('create', ProductVariant::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $variant = $this->route('variant');

        return VariantRules::rules($variant instanceof ProductVariant ? $variant->id : null);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return VariantRules::attributes();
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
        $this->merge(VariantRules::prepare($this->all()));
    }
}
