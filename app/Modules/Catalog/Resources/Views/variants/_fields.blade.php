{{-- Variant fields shared by the product-create form and the variant form. SKU is never an input. --}}
<x-form.input name="variant_name" :label="__('catalog::products.fields.variant_name')" :value="$variant?->variant_name"
              :hint="__('catalog::products.hints.variant_name')" maxlength="150" autocomplete="off" />
<x-form.input name="barcode" :label="__('catalog::products.fields.barcode')" :value="$variant?->barcode" ltr maxlength="50" autocomplete="off" />
<x-form.input name="retail_price" :label="__('catalog::products.fields.retail_price')" :value="$variant?->retail_price"
              ltr inputmode="decimal" required placeholder="0.00" />
<x-form.input name="wholesale_price" :label="__('catalog::products.fields.wholesale_price')" :value="$variant?->wholesale_price"
              ltr inputmode="decimal" required placeholder="0.00" />
<x-form.input name="minimum_stock" type="number" :label="__('catalog::products.fields.minimum_stock')" :value="$variant?->minimum_stock ?? 0"
              :hint="__('catalog::products.hints.minimum_stock')" ltr min="0" step="1" />
