{{--
    Dashboard (DESIGN.md §9). No financial or operational data exists yet, so metrics
    are shown as "not available yet" rather than fake values. Financial tiles are
    owner-only (least privilege until the operations-access decision is made).
--}}
@php($user = auth()->user())

<x-layouts.app :title="__('ui.dashboard.title')">
    <x-page-header
        :title="__('ui.dashboard.welcome', ['name' => $user->name])"
        :subtitle="__('ui.dashboard.subtitle')"
    />

    @can('manage-users')
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <x-card :title="__('ui.dashboard.performance')" :description="__('ui.dashboard.performance_note')" class="xl:col-span-7">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-kpi-card :label="__('ui.dashboard.kpis.sales')" icon="chart" />
                    <x-kpi-card :label="__('ui.dashboard.kpis.net_profit')" icon="receipt" />
                    <x-kpi-card :label="__('ui.dashboard.kpis.cash')" icon="wallet" />
                    <x-kpi-card :label="__('ui.dashboard.kpis.inventory')" icon="box" />
                </div>
            </x-card>

            <x-card :title="__('ui.dashboard.channels')" class="xl:col-span-5">
                <div class="flex h-full min-h-48 flex-col items-center justify-center text-center">
                    <span class="mb-3 flex size-12 items-center justify-center rounded-full bg-neutral-tint text-neutral">
                        <x-icon name="truck" class="size-6" />
                    </span>
                    <p class="font-bold text-heading">{{ __('ui.not_available_yet') }}</p>
                    <p class="mt-1 max-w-sm text-helper text-muted">{{ __('ui.dashboard.channels_note') }}</p>
                </div>
            </x-card>

            <x-card :title="__('ui.dashboard.quick_links')" class="xl:col-span-12">
                <div class="flex flex-wrap gap-3">
                    <x-button icon="plus" :href="route('access.users.create')">{{ __('access::users.add') }}</x-button>
                    <x-button variant="secondary" icon="users" :href="route('access.users.index')">{{ __('ui.dashboard.manage_users') }}</x-button>
                </div>
            </x-card>
        </div>
    @else
        <x-card>
            <x-alert tone="info">{{ __('ui.dashboard.operations_note') }}</x-alert>
        </x-card>
    @endcan
</x-layouts.app>
