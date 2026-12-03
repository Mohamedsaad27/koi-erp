@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('sales::returns.title')">
    <x-page-header :title="__('sales::returns.title')" :subtitle="__('sales::returns.subtitle')" />

    <x-table :is-empty="$returns->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('sales.returns.index') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('sales::returns.search_placeholder') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="50"
                           placeholder="{{ __('sales::returns.search_placeholder') }}" class="form-control ps-10">
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('sales.returns.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::returns.fields.number') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.return_date') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.order') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.customer') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::returns.fields.total') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.settlement') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::returns.fields.refund_outstanding') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('ui.actions.view') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($returns as $return)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 font-bold text-heading sm:px-6"><bdi dir="ltr" class="tabular-nums-ltr">{{ $return->number }}</bdi></td>
                <td class="px-4 py-3 whitespace-nowrap tabular-nums-ltr">{{ DisplayTime::calendarDate($return->return_date) }}</td>
                <td class="px-4 py-3">
                    <bdi dir="ltr" class="tabular-nums-ltr">{{ $return->order_number }}</bdi>
                    <span class="ms-1 text-helper text-muted">{{ $return->channel->label() }}</span>
                </td>
                <td class="px-4 py-3">{{ $return->customer_name }}</td>
                <td class="px-4 py-3 text-end"><x-money :amount="$return->total" /></td>
                <td class="px-4 py-3">{{ __('sales::returns.settlement_short.'.$return->settlement->value) }}</td>
                <td class="px-4 py-3 text-end">
                    @if ($return->refundOutstanding() !== '0.00')
                        <x-status-badge tone="warning"><x-money :amount="$return->refundOutstanding()" /></x-status-badge>
                    @else
                        —
                    @endif
                </td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="eye" :href="route('sales.returns.show', $return)"
                              aria-label="{{ __('sales::returns.show_title', ['number' => $return->number]) }}">
                        {{ __('ui.actions.view') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="return" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('sales::returns.filtered_empty') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('sales.returns.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('sales::returns.empty') }}</p>
                <p class="mt-1 text-helper text-muted">{{ __('sales::returns.empty_hint') }}</p>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$returns" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
