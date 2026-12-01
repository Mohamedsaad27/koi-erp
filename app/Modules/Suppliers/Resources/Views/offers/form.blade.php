@php
    use App\Shared\Support\DisplayTime;

    $title = $offer
        ? __('suppliers::offers.edit_title', ['sku' => $variant['sku'] ?? '', 'supplier' => $supplier->name])
        : __('suppliers::offers.create_title', ['supplier' => $supplier->name]);
@endphp

<x-layouts.app :title="$title">
    <x-page-header
        :title="$title"
        :subtitle="__('suppliers::offers.not_stock_notice')"
        :breadcrumbs="[
            ['label' => __('suppliers::suppliers.title'), 'href' => route('suppliers.index')],
            ['label' => $supplier->name, 'href' => route('suppliers.edit', $supplier)],
            ['label' => $offer ? __('suppliers::offers.edit_crumb') : __('suppliers::offers.create_crumb')],
        ]"
    >
        <x-slot:actions>
            @if ($offer)
                <x-status-badge :tone="$offer->isActive() ? 'success' : 'neutral'">{{ $offer->status->label() }}</x-status-badge>
            @endif
            <x-button variant="secondary" icon="arrow-back" :href="route('suppliers.edit', $supplier)">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        <form method="POST" action="{{ $offer ? route('suppliers.offers.update', $offer) : route('suppliers.offers.store', $supplier) }}"
              data-submit-once novalidate class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @if ($offer)
                @method('PUT')
            @endif

            <x-form.section :title="__('suppliers::offers.sections.details')">
                @if ($offer)
                    <x-form.input name="variant_display" :label="__('suppliers::offers.fields.variant')"
                                  :value="($variant['sku'] ?? '').' — '.($variant['name'] ?? '')" readonly disabled />
                @else
                    <x-form.input name="sku" :label="__('suppliers::offers.fields.sku')" :hint="__('suppliers::offers.hints.sku')"
                                  ltr required maxlength="30" autocomplete="off" placeholder="KOI-000001" />
                @endif
                <x-form.input name="supplier_sku" :label="__('suppliers::offers.fields.supplier_sku')" :value="$offer?->supplier_sku" ltr maxlength="50" autocomplete="off" />
                <x-form.input name="indicative_qty" type="number" :label="__('suppliers::offers.fields.indicative_qty')" :value="$offer?->indicative_qty"
                              :hint="__('suppliers::offers.hints.indicative_qty')" ltr min="0" step="1" />
                @if ($canSeeCosts)
                    <x-form.input name="quoted_cost" :label="__('suppliers::offers.fields.quoted_cost')" :value="$offer?->quoted_cost"
                                  :hint="__('suppliers::offers.hints.quoted_cost')" ltr inputmode="decimal" placeholder="0.0000" />
                @endif
                <div class="flex min-w-0 items-center gap-3 @3xl:col-span-2">
                    <input id="confirm_now" name="confirm_now" type="checkbox" value="1" @checked(old('confirm_now'))
                           class="size-5 rounded border-input text-primary focus:ring-focus">
                    <label for="confirm_now" class="text-body text-ink">{{ __('suppliers::offers.fields.confirm_now') }}</label>
                    @if ($offer)
                        <span class="text-helper text-muted">
                            ({{ __('suppliers::offers.fields.confirmed_at') }}:
                            <span class="tabular-nums-ltr">{{ $offer->confirmed_at ? DisplayTime::dateTime($offer->confirmed_at) : __('suppliers::offers.never_confirmed') }}</span>)
                        </span>
                    @endif
                </div>
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('suppliers::offers.actions.save') }}</x-button>
                <x-button variant="secondary" :href="route('suppliers.edit', $supplier)">{{ __('ui.actions.cancel') }}</x-button>
            </x-form.footer>
        </form>

        @if ($offer && $canSeeCosts)
            <x-table :is-empty="$history->isEmpty()">
                <x-slot:toolbar>
                    <h2 class="text-section font-bold text-heading">{{ __('suppliers::offers.sections.history') }}</h2>
                </x-slot:toolbar>

                <x-slot:head>
                    <tr>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('suppliers::offers.history.effective_at') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('suppliers::offers.history.cost') }}</th>
                        <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('suppliers::offers.history.actor') }}</th>
                    </tr>
                </x-slot:head>

                @foreach ($history as $row)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap sm:px-6"><span class="tabular-nums-ltr">{{ DisplayTime::dateTime($row->effective_at) }}</span></td>
                        <td class="px-4 py-3 text-end"><bdi dir="ltr" class="tabular-nums-ltr">{{ $row->cost }}</bdi> {{ __('ui.currency') }}</td>
                        <td class="px-4 py-3 sm:px-6">{{ $row->actor?->name ?? '—' }}</td>
                    </tr>
                @endforeach

                <x-slot:empty>
                    <p class="text-muted">{{ __('suppliers::offers.history.empty') }}</p>
                </x-slot:empty>
            </x-table>
        @elseif ($offer)
            <x-alert tone="info">{{ __('suppliers::offers.cost_hidden') }}</x-alert>
        @endif

        @if ($offer)
            <x-record-status :active="$offer->isActive()"
                             :archive-route="route('suppliers.offers.archive', $offer)"
                             :restore-route="route('suppliers.offers.restore', $offer)" />
        @endif
    </div>
</x-layouts.app>
