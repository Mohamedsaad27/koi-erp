@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('finance::journals.title')">
    <x-page-header :title="__('finance::journals.title')" :subtitle="__('finance::journals.index_subtitle')" />

    <x-table :is-empty="$entries->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('finance.journals.index') }}" role="search"
                  class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-72">
                    <label for="q" class="sr-only">{{ __('finance::journals.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="30"
                           placeholder="{{ __('finance::journals.search_placeholder') }}"
                           class="form-control ps-10">
                </div>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <label for="from" class="shrink-0 text-helper font-bold text-muted">{{ __('finance::journals.fields.date_from') }}</label>
                    <input id="from" name="from" type="date" value="{{ $from }}" class="form-control sm:w-44">
                </div>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <label for="to" class="shrink-0 text-helper font-bold text-muted">{{ __('finance::journals.fields.date_to') }}</label>
                    <input id="to" name="to" type="date" value="{{ $to }}" class="form-control sm:w-44">
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('finance.journals.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('finance::journals.fields.number') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::journals.fields.business_date') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::journals.fields.purpose') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::journals.fields.description') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('finance::journals.fields.amount') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::journals.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('finance::journals.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($entries as $entry)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 whitespace-nowrap sm:px-6"><bdi dir="ltr" class="tabular-nums-ltr font-bold text-heading">{{ $entry->number }}</bdi></td>
                <td class="px-4 py-3 whitespace-nowrap"><span class="tabular-nums-ltr">{{ DisplayTime::calendarDate($entry->business_date) }}</span></td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $entry->purposeLabel() }}</td>
                <td class="max-w-xs truncate px-4 py-3">{{ $entry->description ?? '—' }}</td>
                <td class="px-4 py-3 text-end"><x-money :amount="$entry->total_debit ?? '0'" /></td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-1.5">
                        <x-status-badge tone="success">{{ $entry->status->label() }}</x-status-badge>
                        @if ($entry->isReversal())
                            <x-status-badge tone="info">{{ __('finance::journals.reversal_badge') }}</x-status-badge>
                        @endif
                        @if ($entry->reversed_by_exists)
                            <x-status-badge tone="warning">{{ __('finance::journals.reversed_badge') }}</x-status-badge>
                        @endif
                    </div>
                </td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="eye" :href="route('finance.journals.show', $entry)"
                              aria-label="{{ __('finance::journals.view_named', ['number' => $entry->number]) }}">
                        {{ __('ui.actions.view') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="receipt" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('finance::journals.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('finance.journals.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('finance::journals.empty') }}</p>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$entries" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
