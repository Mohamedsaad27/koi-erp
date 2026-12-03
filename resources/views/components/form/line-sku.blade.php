{{--
    Searchable item picker cell for document line editors (purchase and sale
    invoices). Used inside an Alpine `documentLines` row template, where `row` and
    `index` are in scope. Matches code, name and barcode; options may carry a
    default `price` and free stock `available` (sale form).
--}}
@props(['label'])

<label class="sr-only" :for="`line-${index}-sku`">{{ $label }}</label>
<div class="relative" x-on:click.outside="closePicker(row)">
    <input :id="`line-${index}-sku`" :name="`lines[${index}][sku]`" x-model="row.sku" data-line-sku
           role="combobox" aria-autocomplete="list" :aria-expanded="row.open ? 'true' : 'false'"
           :aria-controls="`line-${index}-sku-list`"
           :aria-activedescendant="row.open && row.active >= 0 ? `line-${index}-sku-option-${row.active}` : null"
           x-on:input="openPicker(row, $el)" x-on:focus="openPicker(row, $el)"
           x-on:keydown.arrow-down.prevent="movePicker(row, 1, $el)" x-on:keydown.arrow-up.prevent="movePicker(row, -1, $el)"
           x-on:keydown.enter="pickActive(row, $event)"
           x-on:keydown.escape="closePicker(row)" x-on:keydown.tab="closePicker(row)"
           dir="ltr" maxlength="30" autocomplete="off" placeholder="{{ __('ui.line_picker.search') }}"
           title="{{ __('ui.line_picker.search') }}"
           class="form-control" :aria-invalid="row.errors?.sku ? 'true' : null"
           :aria-describedby="`line-${index}-sku-name` + (row.errors?.sku ? ` line-${index}-sku-error` : '')">
    <ul x-show="row.open" x-cloak :id="`line-${index}-sku-list`" role="listbox" :style="row.position"
        aria-label="{{ $label }}"
        class="fixed z-50 max-h-72 overflow-y-auto rounded-control border border-line bg-surface py-1 shadow-card">
        <template x-for="(option, optionIndex) in matches(row)" :key="option.sku">
            <li :id="`line-${index}-sku-option-${optionIndex}`" role="option"
                :aria-selected="row.active === optionIndex ? 'true' : 'false'"
                x-on:mousedown.prevent="choose(row, option)" x-on:mouseenter="row.active = optionIndex"
                :class="row.active === optionIndex ? 'bg-canvas' : ''"
                class="flex min-h-11 cursor-pointer flex-col justify-center px-3 py-2">
                <span class="font-bold text-ink" x-text="option.name"></span>
                <span class="flex flex-wrap items-center gap-x-3 text-helper text-muted">
                    <span dir="ltr" x-text="option.barcode ? `${option.sku} · ${option.barcode}` : option.sku"></span>
                    <template x-if="option.available !== undefined && option.available !== null">
                        <span :class="option.available > 0 ? 'text-success' : 'text-danger'">
                            {{ __('ui.line_picker.available') }} <bdi dir="ltr" class="tabular-nums-ltr" x-text="option.available"></bdi>
                        </span>
                    </template>
                </span>
            </li>
        </template>
        <li x-show="matches(row).length === 0" class="px-3 py-2 text-helper text-muted">{{ __('ui.line_picker.no_results') }}</li>
    </ul>
</div>
<p :id="`line-${index}-sku-name`" class="mt-1 text-helper"
   :class="selectedName(row) ? 'text-muted' : 'text-danger'"
   x-show="!row.open && String(row.sku ?? '').trim() !== '' && !row.errors?.sku"
   x-text="selectedName(row) ?? unknownSkuText"></p>
<p x-show="row.errors?.sku" :id="`line-${index}-sku-error`" class="mt-1 text-helper text-danger" x-text="row.errors?.sku"></p>
