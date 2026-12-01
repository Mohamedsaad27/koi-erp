<x-layouts.app :title="__('finance::financial_accounts.edit_title', ['name' => $account->name])">
    <x-page-header
        :title="$account->name"
        :subtitle="__('finance::financial_accounts.edit_subtitle')"
        :breadcrumbs="[
            ['label' => __('finance::financial_accounts.title'), 'href' => route('finance.financial-accounts.index')],
            ['label' => __('finance::financial_accounts.edit_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-status-badge :tone="$account->isActive() ? 'success' : 'neutral'">{{ $account->status->label() }}</x-status-badge>
            <x-button variant="secondary" icon="arrow-back" :href="route('finance.financial-accounts.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        <form method="POST" action="{{ route('finance.financial-accounts.update', $account) }}" data-submit-once novalidate
              class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @method('PUT')

            <x-form.section :title="__('finance::financial_accounts.sections.details')">
                <x-form.input name="name" :label="__('finance::financial_accounts.fields.name')" :value="$account->name" required maxlength="150" />
                <x-form.input name="type_display" :label="__('finance::financial_accounts.fields.type')" :value="$account->type->label()" readonly disabled />
                <x-form.input name="code_display" :label="__('finance::financial_accounts.fields.code')" :value="$account->chartAccount->code" ltr readonly disabled />
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('ui.actions.save_changes') }}</x-button>
            </x-form.footer>
        </form>

        <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            <h2 class="text-section font-bold text-heading">{{ __('finance::financial_accounts.sections.status') }}</h2>

            @if ($account->isActive())
                <form method="POST" action="{{ route('finance.financial-accounts.archive', $account) }}" data-submit-once novalidate class="mt-5">
                    @csrf
                    <x-alert tone="warning">{{ __('finance::financial_accounts.archive_warning') }}</x-alert>

                    <div class="@container mt-5">
                        <div class="grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
                            <x-form.input name="reason" :label="__('finance::financial_accounts.fields.reason')"
                                          :hint="__('finance::financial_accounts.hints.archive_reason')" required maxlength="500" />
                        </div>
                    </div>

                    <x-form.footer>
                        <x-button variant="danger">{{ __('finance::financial_accounts.actions.archive') }}</x-button>
                    </x-form.footer>
                </form>
            @else
                <form method="POST" action="{{ route('finance.financial-accounts.restore', $account) }}" data-submit-once novalidate class="mt-5">
                    @csrf
                    <div class="@container">
                        <div class="grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
                            <x-form.input name="reason" :label="__('finance::financial_accounts.fields.reason')" maxlength="500" />
                        </div>
                    </div>

                    <x-form.footer>
                        <x-button>{{ __('finance::financial_accounts.actions.restore') }}</x-button>
                    </x-form.footer>
                </form>
            @endif
        </section>
    </div>
</x-layouts.app>
