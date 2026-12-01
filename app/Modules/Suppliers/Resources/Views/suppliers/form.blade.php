@php
    use App\Shared\Support\DisplayTime;

    $title = $supplier ? $supplier->name : __('suppliers::suppliers.create_title');
@endphp

<x-layouts.app :title="$title">
    <x-page-header
        :title="$title"
        :subtitle="__('suppliers::suppliers.form_subtitle')"
        :breadcrumbs="[
            ['label' => __('suppliers::suppliers.title'), 'href' => route('suppliers.index')],
            ['label' => $supplier ? __('suppliers::suppliers.edit_crumb') : __('suppliers::suppliers.create_title')],
        ]"
    >
        @if ($supplier)
            <x-slot:actions>
                <x-status-badge :tone="$supplier->isActive() ? 'success' : 'neutral'">{{ $supplier->status->label() }}</x-status-badge>
                <x-button variant="secondary" icon="arrow-back" :href="route('suppliers.index')">{{ __('ui.actions.back') }}</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="space-y-6">
        <form method="POST" action="{{ $supplier ? route('suppliers.update', $supplier) : route('suppliers.store') }}"
              data-submit-once novalidate class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @if ($supplier)
                @method('PUT')
            @endif

            <x-form.section :title="__('suppliers::suppliers.sections.details')">
                <x-form.input name="name" :label="__('suppliers::suppliers.fields.name')" :value="$supplier?->name" required maxlength="200" autocomplete="off" />
                <x-form.input name="phone" type="tel" :label="__('suppliers::suppliers.fields.phone')" :value="$supplier?->phone" ltr maxlength="30" autocomplete="off" />
                <x-form.textarea name="address" :label="__('suppliers::suppliers.fields.address')" :value="$supplier?->address" rows="2" maxlength="500" />
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('suppliers::suppliers.actions.save') }}</x-button>
                <x-button variant="secondary" :href="route('suppliers.index')">{{ __('ui.actions.cancel') }}</x-button>
            </x-form.footer>
        </form>

        @if ($supplier)
            <x-table :is-empty="$offers->isEmpty()">
                <x-slot:toolbar>
                    <div>
                        <h2 class="text-section font-bold text-heading">{{ __('suppliers::offers.section') }}</h2>
                        <p class="text-helper text-muted">{{ __('suppliers::offers.not_stock_notice') }}</p>
                    </div>
                    <x-button variant="secondary" size="sm" icon="plus" :href="route('suppliers.offers.create', $supplier)">{{ __('suppliers::offers.add') }}</x-button>
                </x-slot:toolbar>

                <x-slot:head>
                    <tr>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('suppliers::offers.fields.variant') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('suppliers::offers.fields.supplier_sku') }}</th>
                        @if ($canSeeCosts)
                            <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('suppliers::offers.fields.quoted_cost') }}</th>
                        @endif
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('suppliers::offers.fields.indicative_qty') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('suppliers::offers.fields.confirmed_at') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('suppliers::offers.fields.status') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('suppliers::offers.fields.actions') }}</span></th>
                    </tr>
                </x-slot:head>

                @foreach ($offers as $offer)
                    @php($variant = $variants[$offer->variant_id] ?? null)
                    <tr class="transition hover:bg-canvas/60">
                        <td class="min-w-56 px-4 py-3 sm:px-6">
                            <p class="font-bold text-heading">{{ $variant['name'] ?? '—' }}</p>
                            <p class="text-helper text-muted"><bdi dir="ltr">{{ $variant['sku'] ?? '' }}</bdi></p>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">@if ($offer->supplier_sku)<bdi dir="ltr">{{ $offer->supplier_sku }}</bdi>@else — @endif</td>
                        @if ($canSeeCosts)
                            <td class="px-4 py-3 text-end whitespace-nowrap">@if ($offer->quoted_cost !== null)<bdi dir="ltr" class="tabular-nums-ltr">{{ $offer->quoted_cost }}</bdi> {{ __('ui.currency') }}@else — @endif</td>
                        @endif
                        <td class="px-4 py-3"><span class="tabular-nums-ltr">{{ $offer->indicative_qty ?? '—' }}</span></td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="tabular-nums-ltr">{{ $offer->confirmed_at ? DisplayTime::dateTime($offer->confirmed_at) : __('suppliers::offers.never_confirmed') }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <x-status-badge :tone="$offer->isActive() ? 'success' : 'neutral'">{{ $offer->status->label() }}</x-status-badge>
                        </td>
                        <td class="px-4 py-3 text-end sm:px-6">
                            <x-button variant="tertiary" size="sm" icon="pencil" :href="route('suppliers.offers.edit', $offer)"
                                      aria-label="{{ __('suppliers::offers.edit_named', ['sku' => $variant['sku'] ?? '']) }}">
                                {{ __('ui.actions.edit') }}
                            </x-button>
                        </td>
                    </tr>
                @endforeach

                <x-slot:empty>
                    <x-icon name="box" class="mx-auto mb-3 size-8 text-muted" />
                    <p class="font-bold text-heading">{{ __('suppliers::offers.empty') }}</p>
                </x-slot:empty>

                <x-slot:footer>
                    <x-pagination :paginator="$offers" />
                </x-slot:footer>
            </x-table>

            <x-record-status :active="$supplier->isActive()"
                             :archive-route="route('suppliers.archive', $supplier)"
                             :restore-route="route('suppliers.restore', $supplier)" />
        @endif
    </div>
</x-layouts.app>
