@php($title = $category ? $category->name : __('catalog::categories.create_title'))

<x-layouts.app :title="$title">
    <x-page-header
        :title="$title"
        :subtitle="__('catalog::categories.form_subtitle')"
        :breadcrumbs="[
            ['label' => __('catalog::categories.title'), 'href' => route('catalog.categories.index')],
            ['label' => $category ? __('catalog::categories.edit_crumb') : __('catalog::categories.create_title')],
        ]"
    >
        @if ($category)
            <x-slot:actions>
                <x-status-badge :tone="$category->isActive() ? 'success' : 'neutral'">{{ $category->status->label() }}</x-status-badge>
                <x-button variant="secondary" icon="arrow-back" :href="route('catalog.categories.index')">{{ __('ui.actions.back') }}</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="space-y-6">
        <form method="POST" action="{{ $category ? route('catalog.categories.update', $category) : route('catalog.categories.store') }}"
              data-submit-once novalidate class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @if ($category)
                @method('PUT')
            @endif

            <x-form.section :title="__('catalog::categories.sections.details')">
                <x-form.input name="name" :label="__('catalog::categories.fields.name')" :value="$category?->name" required maxlength="150" autocomplete="off" />
                @if ($hasChildren ?? false)
                    <x-form.input name="parent_display" :label="__('catalog::categories.fields.parent')" :value="__('catalog::categories.no_parent')"
                                  :hint="__('catalog::categories.has_children_note')" readonly disabled />
                @else
                    <x-form.select name="parent_id" :label="__('catalog::categories.fields.parent')" :options="$parents" :selected="$category?->parent_id" />
                @endif
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('catalog::categories.actions.save') }}</x-button>
                <x-button variant="secondary" :href="route('catalog.categories.index')">{{ __('ui.actions.cancel') }}</x-button>
            </x-form.footer>
        </form>

        @if ($category)
            <x-record-status :active="$category->isActive()"
                             :archive-route="route('catalog.categories.archive', $category)"
                             :restore-route="route('catalog.categories.restore', $category)" />
        @endif
    </div>
</x-layouts.app>
