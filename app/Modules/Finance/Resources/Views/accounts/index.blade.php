<x-layouts.app :title="__('finance::accounts.title')">
    <x-page-header :title="__('finance::accounts.title')" :subtitle="__('finance::accounts.index_subtitle')" />

    <x-alert tone="info" class="mb-6">{{ __('finance::accounts.proposed_notice') }}</x-alert>

    <x-table :is-empty="$accounts->isEmpty()">
        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('finance::accounts.fields.code') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::accounts.fields.name') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::accounts.fields.type') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::accounts.fields.normal_balance') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::accounts.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('finance::accounts.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($accounts as $account)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 whitespace-nowrap sm:px-6">
                    <bdi dir="ltr" @class(['tabular-nums-ltr', 'ps-6' => $account->parent_id !== null, 'font-bold text-heading' => ! $account->posting_allowed])>{{ $account->code }}</bdi>
                </td>
                <td class="px-4 py-3">
                    <div @class(['flex flex-wrap items-center gap-2', 'ps-6' => $account->parent_id !== null])>
                        <span @class(['font-bold text-heading' => ! $account->posting_allowed])>{{ $account->name_ar }}</span>
                        @unless ($account->posting_allowed)
                            <x-status-badge tone="info">{{ __('finance::accounts.header_badge') }}</x-status-badge>
                        @endunless
                        @if ($account->financial_account_exists)
                            <x-status-badge tone="neutral">{{ __('finance::accounts.treasury_badge') }}</x-status-badge>
                        @endif
                    </div>
                </td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $account->type->label() }}</td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $account->normal_balance->label() }}</td>
                <td class="px-4 py-3">
                    <x-status-badge :tone="$account->status === \App\Shared\Enums\RecordStatus::Active ? 'success' : 'neutral'">{{ $account->status->label() }}</x-status-badge>
                </td>
                <td class="px-4 py-3 text-end sm:px-6">
                    @unless ($account->financial_account_exists)
                        <x-button variant="tertiary" size="sm" icon="pencil" :href="route('finance.accounts.edit', $account)"
                                  aria-label="{{ __('finance::accounts.edit_named', ['name' => $account->name_ar]) }}">
                            {{ __('ui.actions.edit') }}
                        </x-button>
                    @endunless
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="chart" class="mx-auto mb-3 size-8 text-muted" />
            <p class="font-bold text-heading">{{ __('finance::accounts.empty') }}</p>
        </x-slot:empty>
    </x-table>
</x-layouts.app>
