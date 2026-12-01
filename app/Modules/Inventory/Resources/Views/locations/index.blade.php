<x-layouts.app :title="__('inventory::locations.title')">
    <x-page-header :title="__('inventory::locations.title')" :subtitle="__('inventory::locations.index_subtitle')">
        <x-slot:actions>
            <x-button :href="route('inventory.locations.create')" icon="plus">{{ __('inventory::locations.add') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$locations->isEmpty()">
        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('inventory::locations.fields.name') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('inventory::locations.fields.type') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('inventory::locations.fields.supplier') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('inventory::locations.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('inventory::locations.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($locations as $location)
            <tr class="transition hover:bg-canvas/60">
                <td class="px-4 py-3 sm:px-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-heading">{{ $location->name }}</span>
                        @if ($location->is_system)
                            <x-status-badge tone="info">{{ __('inventory::locations.system_badge') }}</x-status-badge>
                        @endif
                    </div>
                </td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $location->type->label() }}</td>
                <td class="px-4 py-3">{{ $location->supplier_id ? ($supplierNames[$location->supplier_id] ?? '—') : '—' }}</td>
                <td class="px-4 py-3">
                    <x-status-badge :tone="$location->isActive() ? 'success' : 'neutral'">{{ $location->status->label() }}</x-status-badge>
                </td>
                <td class="px-4 py-3 text-end sm:px-6">
                    <x-button variant="tertiary" size="sm" icon="pencil" :href="route('inventory.locations.edit', $location)"
                              aria-label="{{ __('inventory::locations.edit_named', ['name' => $location->name]) }}">
                        {{ __('ui.actions.edit') }}
                    </x-button>
                </td>
            </tr>
        @endforeach

        <x-slot:empty>
            <x-icon name="box" class="mx-auto mb-3 size-8 text-muted" />
            <p class="font-bold text-heading">{{ __('inventory::locations.empty') }}</p>
        </x-slot:empty>
    </x-table>
</x-layouts.app>
