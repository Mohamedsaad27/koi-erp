<x-layouts.app :title="__('finance::accounts.edit_title', ['code' => $account->code])">
    <x-page-header
        :title="$account->name_ar"
        :subtitle="__('finance::accounts.edit_subtitle')"
        :breadcrumbs="[
            ['label' => __('finance::accounts.title'), 'href' => route('finance.accounts.index')],
            ['label' => __('finance::accounts.edit_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow-back" :href="route('finance.accounts.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($isTreasury)
        <x-alert tone="info">{{ __('finance::accounts.treasury_rename_note') }}</x-alert>
    @else
        <form method="POST" action="{{ route('finance.accounts.update', $account) }}" data-submit-once novalidate
              class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @method('PUT')

            <x-form.section :title="__('finance::accounts.sections.details')">
                <x-form.input name="code" :label="__('finance::accounts.fields.code')" :value="$account->code" ltr readonly disabled />
                <x-form.input name="type" :label="__('finance::accounts.fields.type')" :value="$account->type->label()" readonly disabled />
                <x-form.input name="name_ar" :label="__('finance::accounts.fields.name')" :value="$account->name_ar" required maxlength="150" />
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('ui.actions.save_changes') }}</x-button>
                <x-button variant="secondary" :href="route('finance.accounts.index')">{{ __('ui.actions.cancel') }}</x-button>
            </x-form.footer>
        </form>
    @endif
</x-layouts.app>
