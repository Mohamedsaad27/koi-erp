<?php

namespace App\Modules\Suppliers\Requests;

use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Suppliers\Models\Supplier;
use App\Modules\Suppliers\Models\SupplierProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Create: the variant is chosen by SKU (resolved through Catalog's public
 * FindVariant). Update: the variant is fixed. The quoted cost is dropped for
 * anyone who may not manage costs; SaveSupplierOffer refuses it as well.
 */
class SaveSupplierOfferRequest extends FormRequest
{
    /** Up to 14 integer digits and 4 decimals: DECIMAL(18,4). */
    private const COST_PATTERN = '/^\d{1,14}(\.\d{1,4})?$/';

    private ?int $resolvedVariantId = null;

    public function authorize(): bool
    {
        $offer = $this->offer();

        return $offer
            ? $this->user()->can('update', $offer)
            : $this->user()->can('create', SupplierProduct::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sku' => [$this->offer() ? 'prohibited' : 'required', 'string', 'max:30'],
            'supplier_sku' => ['nullable', 'string', 'max:50'],
            'indicative_qty' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'confirm_now' => ['boolean'],
            'quoted_cost' => ['nullable', 'string', 'regex:'.self::COST_PATTERN],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->offer() || $validator->errors()->has('sku')) {
                return;
            }

            $variant = app(FindVariant::class)->bySku((string) $this->input('sku'));

            if ($variant === null) {
                $validator->errors()->add('sku', __('suppliers::offers.errors.unknown_sku'));

                return;
            }

            $exists = SupplierProduct::query()
                ->where('supplier_id', $this->supplier()->id)
                ->where('variant_id', $variant['id'])
                ->exists();

            if ($exists) {
                $validator->errors()->add('sku', __('suppliers::offers.errors.duplicate'));

                return;
            }

            $this->resolvedVariantId = $variant['id'];
        }];
    }

    public function variantId(): ?int
    {
        return $this->resolvedVariantId;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'sku' => __('suppliers::offers.fields.sku'),
            'supplier_sku' => __('suppliers::offers.fields.supplier_sku'),
            'indicative_qty' => __('suppliers::offers.fields.indicative_qty'),
            'quoted_cost' => __('suppliers::offers.fields.quoted_cost'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['quoted_cost.regex' => __('suppliers::offers.errors.cost_format')];
    }

    protected function prepareForValidation(): void
    {
        $digits = ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.'];

        $input = [
            'supplier_sku' => $this->filled('supplier_sku') ? trim((string) $this->input('supplier_sku')) : null,
            'indicative_qty' => $this->filled('indicative_qty') ? $this->input('indicative_qty') : null,
            'confirm_now' => $this->boolean('confirm_now'),
            'quoted_cost' => $this->filled('quoted_cost') ? strtr(trim((string) $this->input('quoted_cost')), $digits) : null,
        ];

        // Cost data is owner-only: silently ignore it from anyone else.
        if ($this->user()?->cannot('manageCosts', SupplierProduct::class)) {
            $input['quoted_cost'] = null;
        }

        if ($this->has('sku')) {
            $input['sku'] = mb_strtoupper(trim((string) $this->input('sku')));
        }

        $this->merge($input);
    }

    private function offer(): ?SupplierProduct
    {
        $offer = $this->route('offer');

        return $offer instanceof SupplierProduct ? $offer : null;
    }

    private function supplier(): Supplier
    {
        $supplier = $this->route('supplier');

        return $supplier instanceof Supplier ? $supplier : $this->offer()->supplier;
    }
}
