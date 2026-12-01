@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('finance::journals.show_title', ['number' => $entry->number])">
    <x-page-header
        :title="__('finance::journals.show_title', ['number' => $entry->number])"
        :subtitle="$entry->description"
        :breadcrumbs="[
            ['label' => __('finance::journals.title'), 'href' => route('finance.journals.index')],
            ['label' => __('finance::journals.show_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-status-badge tone="success">{{ $entry->status->label() }}</x-status-badge>
            <x-button variant="secondary" icon="arrow-back" :href="route('finance.journals.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        @if ($entry->reversalOf)
            <x-alert tone="info">
                {{ __('finance::journals.reverses') }}
                <a href="{{ route('finance.journals.show', $entry->reversalOf) }}" class="font-bold underline"><bdi dir="ltr">{{ $entry->reversalOf->number }}</bdi></a>
            </x-alert>
        @endif

        @if ($entry->reversedBy)
            <x-alert tone="warning">
                {{ __('finance::journals.reversed_by') }}
                <a href="{{ route('finance.journals.show', $entry->reversedBy) }}" class="font-bold underline"><bdi dir="ltr">{{ $entry->reversedBy->number }}</bdi></a>
            </x-alert>
        @endif

        <x-card :title="__('finance::journals.summary')">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('finance::journals.fields.number') }}</dt>
                    <dd class="mt-1"><bdi dir="ltr" class="tabular-nums-ltr">{{ $entry->number }}</bdi></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('finance::journals.fields.business_date') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::calendarDate($entry->business_date) }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('finance::journals.fields.source') }}</dt>
                    <dd class="mt-1">{{ $entry->sourceLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('finance::journals.fields.purpose') }}</dt>
                    <dd class="mt-1">{{ $entry->purposeLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('finance::journals.fields.posted_at') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::dateTime($entry->posted_at) }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('finance::journals.fields.actor') }}</dt>
                    <dd class="mt-1">{{ $entry->actor?->name ?? __('finance::journals.system_actor') }}</dd>
                </div>
            </dl>
        </x-card>

        <x-table>
            <x-slot:toolbar>
                <h2 class="text-section font-bold text-heading">{{ __('finance::journals.lines') }}</h2>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('finance::journals.fields.account') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::journals.fields.line_description') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('finance::journals.fields.debit') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6">{{ __('finance::journals.fields.credit') }}</th>
                </tr>
            </x-slot:head>

            @foreach ($entry->lines as $line)
                <tr>
                    <td class="px-4 py-3 sm:px-6">
                        <bdi dir="ltr" class="tabular-nums-ltr text-muted">{{ $line->account->code }}</bdi>
                        <span class="ms-2">{{ $line->account->name_ar }}</span>
                    </td>
                    <td class="px-4 py-3">{{ $line->description ?? '—' }}</td>
                    <td class="px-4 py-3 text-end">
                        @if ($line->debit !== '0.00')<x-money :amount="$line->debit" />@else — @endif
                    </td>
                    <td class="px-4 py-3 text-end sm:px-6">
                        @if ($line->credit !== '0.00')<x-money :amount="$line->credit" />@else — @endif
                    </td>
                </tr>
            @endforeach

            <tr class="bg-canvas font-bold text-heading">
                <td class="px-4 py-3 sm:px-6" colspan="2">{{ __('finance::journals.fields.total') }}</td>
                <td class="px-4 py-3 text-end"><x-money :amount="$totalDebit" /></td>
                <td class="px-4 py-3 text-end sm:px-6"><x-money :amount="$totalCredit" /></td>
            </tr>
        </x-table>
    </div>
</x-layouts.app>
