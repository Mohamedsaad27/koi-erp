<x-layouts.app :title="__('catalog::categories.title')">
    <x-page-header :title="__('catalog::categories.title')" :subtitle="__('catalog::categories.index_subtitle')">
        <x-slot:actions>
            <x-button :href="route('catalog.categories.create')" icon="plus">{{ __('catalog::categories.add') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table :is-empty="$mainCategories->isEmpty()">
        <x-slot:head>
            <tr>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('catalog::categories.fields.name') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('catalog::categories.fields.products_count') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('catalog::categories.fields.status') }}</th>
                <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink sm:px-6"><span class="sr-only">{{ __('catalog::categories.fields.actions') }}</span></th>
            </tr>
        </x-slot:head>

        @foreach ($mainCategories as $main)
            @foreach ([$main, ...$main->children] as $category)
                @php($isChild = $category->parent_id !== null)
                <tr class="transition hover:bg-canvas/60">
                    <td class="px-4 py-3 sm:px-6">
                        <div @class(['flex items-center gap-2', 'ps-6' => $isChild])>
                            <span @class(['font-bold text-heading' => ! $isChild])>{{ $category->name }}</span>
                            @if ($isChild)
                                <x-status-badge tone="info">{{ __('catalog::categories.sub_badge') }}</x-status-badge>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3"><span class="tabular-nums-ltr">{{ $category->products_count }}</span></td>
                    <td class="px-4 py-3">
                        <x-status-badge :tone="$category->isActive() ? 'success' : 'neutral'">{{ $category->status->label() }}</x-status-badge>
                    </td>
                    <td class="px-4 py-3 text-end sm:px-6">
                        <x-button variant="tertiary" size="sm" icon="pencil" :href="route('catalog.categories.edit', $category)"
                                  aria-label="{{ __('catalog::categories.edit_named', ['name' => $category->name]) }}">
                            {{ __('ui.actions.edit') }}
                        </x-button>
                    </td>
                </tr>
            @endforeach
        @endforeach

        <x-slot:empty>
            <x-icon name="box" class="mx-auto mb-3 size-8 text-muted" />
            <p class="font-bold text-heading">{{ __('catalog::categories.empty') }}</p>
            <x-button class="mt-4" icon="plus" :href="route('catalog.categories.create')">{{ __('catalog::categories.add') }}</x-button>
        </x-slot:empty>
    </x-table>
</x-layouts.app>
