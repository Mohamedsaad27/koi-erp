@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.app :title="__('access::users.title')">
    <x-page-header :title="__('access::users.title')" :subtitle="__('access::users.index_subtitle')">
        <x-slot:actions>
            <x-button :href="route('access.users.create')" icon="plus">{{ __('access::users.add') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$users->isEmpty()">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('access.users.index') }}" role="search"
                  class="flex w-full flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <label for="q" class="sr-only">{{ __('access::users.search_label') }}</label>
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-[18px] text-muted" />
                    <input id="q" name="q" type="search" value="{{ $search }}" maxlength="100"
                           placeholder="{{ __('access::users.search_placeholder') }}"
                           class="form-control ps-10">
                </div>

                <div class="w-full sm:w-44">
                    <label for="status" class="sr-only">{{ __('access::users.fields.status') }}</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">{{ __('access::users.all_statuses') }}</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="secondary">{{ __('ui.actions.apply') }}</x-button>

                @if ($filtered)
                    <x-button variant="tertiary" :href="route('access.users.index')">{{ __('ui.actions.reset') }}</x-button>
                @endif
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 text-start font-bold text-ink sm:px-6">{{ __('access::users.fields.user') }}</th>
                <th scope="col" class="h-12 px-4 text-start font-bold text-ink">{{ __('access::users.fields.role') }}</th>
                <th scope="col" class="h-12 px-4 text-start font-bold text-ink">{{ __('access::users.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 text-start font-bold text-ink">{{ __('access::users.fields.created_at') }}</th>
                <th scope="col" class="h-12 px-4 text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('access::users.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($users as $user)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 sm:px-6">
                    <div class="flex items-center gap-3">
                        <x-avatar :name="$user->name" size="sm" />
                        <div class="min-w-0">
                            <p class="truncate font-bold text-heading">{{ $user->name }}</p>
                            <p class="truncate text-helper text-muted"><bdi dir="ltr">{{ $user->email }}</bdi></p>
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $user->role->label() }}</td>
                <td class="px-4 py-3">
                    <x-status-badge :tone="$user->isActive() ? 'success' : 'neutral'">{{ $user->status->label() }}</x-status-badge>
                </td>
                <td class="px-4 py-3 whitespace-nowrap"><span class="tabular-nums-ltr">{{ DisplayTime::date($user->created_at) }}</span></td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="pencil" :href="route('access.users.edit', $user)"
                              aria-label="{{ __('access::users.edit_named', ['name' => $user->name]) }}">
                        {{ __('ui.actions.edit') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="search" class="mx-auto mb-3 size-8 text-muted" />
            @if ($filtered)
                <p class="font-bold text-heading">{{ __('access::users.empty_filtered') }}</p>
                <x-button variant="secondary" class="mt-4" :href="route('access.users.index')">{{ __('ui.actions.reset') }}</x-button>
            @else
                <p class="font-bold text-heading">{{ __('access::users.empty') }}</p>
                <x-button class="mt-4" icon="plus" :href="route('access.users.create')">{{ __('access::users.add') }}</x-button>
            @endif
        </x-slot:empty>

        <x-slot:footer>
            <x-pagination :paginator="$users" />
        </x-slot:footer>
    </x-table>
</x-layouts.app>
