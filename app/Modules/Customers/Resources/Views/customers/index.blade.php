<x-layouts.app :title="__('customers::customers.title')">
    <x-page-header :title="__('customers::customers.title')" :subtitle="__('customers::customers.index_subtitle')">
        <x-slot:actions>
            <x-button :href="route('customers.create')" icon="plus">{{ __('customers::customers.add') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$customers->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('customers.index') }}" role="search" class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('customers::customers.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('customers::customers.search_placeholder') }}" class="form-control ps-10">
                </div>

                <div class="w-full sm:w-40">
                    <label for="type" class="sr-only">{{ __('customers::customers.fields.type') }}</label>
                    <select id="type" name="type" class="form-control">
                        <option value="">{{ __('customers::customers.all_types') }}</option>
                        @foreach ($types as $option)
                            <option value="{{ $option->value }}" @selected($type === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-40">
                    <label for="status" class="sr-only">{{ __('customers::customers.fields.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('ui.record_status.all') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('customers.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('customers::customers.fields.name') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('customers::customers.fields.type') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('customers::customers.fields.phone') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('customers::customers.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('customers::customers.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($customers as $customer)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 font-bold text-heading sm:px-6">{{ $customer->name }}</td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $customer->type->label() }}</td>
                <td class="px-4 py-3 whitespace-nowrap">@if ($customer->normalized_phone)<bdi dir="ltr" class="tabular-nums-ltr">{{ $customer->normalized_phone }}</bdi>@else — @endif</td>
                <td class="px-4 py-3">
                    <x-status-badge :tone="$customer->isActive() ? 'success' : 'neutral'">{{ $customer->status->label() }}</x-status-badge>
                </td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="pencil" :href="route('customers.edit', $customer)"
                              aria-label="{{ __('customers::customers.edit_named', ['name' => $customer->name]) }}">
                        {{ __('ui.actions.edit') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="users" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('customers::customers.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('customers.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('customers::customers.empty') }}</p>
                <x-button class="mt-4" icon="plus" :href="route('customers.create')">{{ __('customers::customers.add') }}</x-button>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$customers" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
