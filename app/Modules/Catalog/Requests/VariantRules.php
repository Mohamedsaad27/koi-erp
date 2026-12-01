<?php

namespace App\Modules\Catalog\Requests;

use Illuminate\Validation\Rule;

/**
 * Validation shared by the product-create form and the variant forms.
 */
final class VariantRules
{
    /** Up to 16 integer digits and 2 decimals: DECIMAL(18,2), no sign, no exponent. */
    public const PRICE_PATTERN = '/^\d{1,16}(\.\d{1,2})?$/';

    /**
     * @return array<string, mixed>
     */
    public static function rules(?int $ignoreVariantId = null): array
    {
        return [
            'variant_name' => ['nullable', 'string', 'max:150'],
            'barcode' => ['nullable', 'string', 'max:50', Rule::unique('product_variants', 'barcode')->ignore($ignoreVariantId)],
            'retail_price' => ['required', 'string', 'regex:'.self::PRICE_PATTERN],
            'wholesale_price' => ['required', 'string', 'regex:'.self::PRICE_PATTERN],
            'minimum_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'variant_name' => __('catalog::products.fields.variant_name'),
            'barcode' => __('catalog::products.fields.barcode'),
            'retail_price' => __('catalog::products.fields.retail_price'),
            'wholesale_price' => __('catalog::products.fields.wholesale_price'),
            'minimum_stock' => __('catalog::products.fields.minimum_stock'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'retail_price.regex' => __('catalog::products.errors.price_format'),
            'wholesale_price.regex' => __('catalog::products.errors.price_format'),
        ];
    }

    /**
     * Trim text inputs and convert Arabic-Indic digits in prices to Western digits.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function prepare(array $input): array
    {
        $digits = ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.'];
        $prepared = [];

        foreach (['retail_price', 'wholesale_price'] as $field) {
            if (array_key_exists($field, $input) && $input[$field] !== null) {
                $prepared[$field] = strtr(trim((string) $input[$field]), $digits);
            }
        }

        foreach (['variant_name', 'barcode'] as $field) {
            if (array_key_exists($field, $input) && $input[$field] !== null) {
                $prepared[$field] = trim((string) $input[$field]);
            }
        }

        if (($input['minimum_stock'] ?? '') === '' || ($input['minimum_stock'] ?? null) === null) {
            $prepared['minimum_stock'] = 0;
        }

        return $prepared;
    }
}
