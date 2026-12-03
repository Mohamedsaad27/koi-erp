{{--
    Returns of a sold order, with the entry point for a new return (Phase 4C).
    Expects $order with its returns loaded.
--}}
@php use App\Shared\Support\DisplayTime; @endphp

@if ($order->isReturnable() || $order->returns->isNotEmpty())
    <x-table :is-empty="$order->returns->isEmpty()">
        <x-slot:toolbar>
            <h2 class="text-section font-bold text-heading">{{ __('sales::returns.sections.order_returns') }}</h2>
            @if ($order->isReturnable())
                @can('create', [\App\Modules\Sales\Models\SalesReturn::class, $order])
                    <x-button variant="secondary" icon="return" :href="route('sales.returns.create', ['order' => $order->id])">{{ __('sales::returns.actions.create') }}</x-button>
                @endcan
            @endif
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::returns.fields.number') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.return_date') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.settlement') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::returns.fields.total') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::returns.fields.refund_outstanding') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('ui.actions.view') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($order->returns as $return)
            <tr>
                <td class="px-4 py-3 font-bold text-heading sm:px-6"><bdi dir="ltr" class="tabular-nums-ltr">{{ $return->number }}</bdi></td>
                <td class="px-4 py-3 whitespace-nowrap tabular-nums-ltr">{{ DisplayTime::calendarDate($return->return_date) }}</td>
                <td class="px-4 py-3">{{ __('sales::returns.settlement_short.'.$return->settlement->value) }}</td>
                <td class="px-4 py-3 text-end"><x-money :amount="$return->total" /></td>
                <td class="px-4 py-3 text-end">@if ($return->refundOutstanding() !== '0.00')<x-money :amount="$return->refundOutstanding()" />@else — @endif</td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="eye" :href="route('sales.returns.show', $return)"
                              aria-label="{{ __('sales::returns.show_title', ['number' => $return->number]) }}">
                        {{ __('ui.actions.view') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <p class="text-muted">{{ __('sales::returns.empty') }}</p>
        </x-slot:empty>
    </x-table>
@endif
