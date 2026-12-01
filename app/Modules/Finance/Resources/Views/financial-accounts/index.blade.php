@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('finance::financial_accounts.title')">
    <x-page-header :title="__('finance::financial_accounts.title')" :subtitle="__('finance::financial_accounts.index_subtitle')">
        <x-slot:actions>
            <x-button :href="route('finance.financial-accounts.create')" icon="plus">{{ __('finance::financial_accounts.add') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$accounts->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('finance.financial-accounts.index') }}" role="search"
                  class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('finance::financial_accounts.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('finance::financial_accounts.search_placeholder') }}"
                           class="form-control ps-10">
                </div>

                <div class="w-full sm:w-44">
                    <label for="type" class="sr-only">{{ __('finance::financial_accounts.fields.type') }}</label>
                    <select id="type" name="type" class="form-control">
                        <option value="">{{ __('finance::financial_accounts.all_types') }}</option>
                        @foreach ($types as $option)
                            <option value="{{ $option->value }}" @selected($type === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-44">
                    <label for="status" class="sr-only">{{ __('finance::financial_accounts.fields.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('finance::financial_accounts.all_statuses') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('finance.financial-accounts.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('finance::financial_accounts.fields.name') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::financial_accounts.fields.type') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::financial_accounts.fields.code') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::financial_accounts.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('finance::financial_accounts.fields.created_at') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('finance::financial_accounts.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($accounts as $account)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 font-bold text-heading sm:px-6">{{ $account->name }}</td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $account->type->label() }}</td>
                <td class="px-4 py-3 whitespace-nowrap"><bdi dir="ltr" class="tabular-nums-ltr">{{ $account->chartAccount->code }}</bdi></td>
                <td class="px-4 py-3">
                    <x-status-badge :tone="$account->isActive() ? 'success' : 'neutral'">{{ $account->status->label() }}</x-status-badge>
                </td>
                <td class="px-4 py-3 whitespace-nowrap"><span class="tabular-nums-ltr">{{ DisplayTime::date($account->created_at) }}</span></td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="pencil" :href="route('finance.financial-accounts.edit', $account)"
                              aria-label="{{ __('finance::financial_accounts.edit_named', ['name' => $account->name]) }}">
                        {{ __('ui.actions.edit') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="wallet" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('finance::financial_accounts.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('finance.financial-accounts.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('finance::financial_accounts.empty') }}</p>
                <x-button class="mt-4" icon="plus" :href="route('finance.financial-accounts.create')">{{ __('finance::financial_accounts.add') }}</x-button>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$accounts" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
