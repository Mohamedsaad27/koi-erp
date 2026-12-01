@php
    use App\Shared\Support\DisplayTime;

    $roleOptions = collect($roles)->mapWithKeys(fn ($role) => [$role->value => $role->label()])->all();
    $isSelf = $user->is(auth()->user());
@endphp

<x-layouts.app :title="__('access::users.edit_title', ['name' => $user->name])">
    <x-page-header
        :title="$user->name"
        :subtitle="__('access::users.edit_subtitle')"
        :breadcrumbs="[
            ['label' => __('access::users.title'), 'href' => route('access.users.index')],
            ['label' => __('access::users.edit_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-status-badge :tone="$user->isActive() ? 'success' : 'neutral'">{{ $user->status->label() }}</x-status-badge>
            <x-button variant="secondary" icon="arrow-back" :href="route('access.users.index')">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        {{-- Details --}}
        <form method="POST" action="{{ route('access.users.update', $user) }}" data-submit-once novalidate
              class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @method('PUT')

            <x-form.section :title="__('access::users.sections.details')">
                <x-form.input name="name" :label="__('access::users.fields.name')" :value="$user->name" required />
                <x-form.input name="email" type="email" :label="__('access::users.fields.email')" :value="$user->email" ltr required />
                <x-form.select name="role" :label="__('access::users.fields.role')" :options="$roleOptions" :selected="$user->role->value" required />
            </x-form.section>

            <x-form.footer>
                <x-button icon="check-circle">{{ __('ui.actions.save_changes') }}</x-button>
            </x-form.footer>
        </form>

        {{-- Password reset --}}
        <form method="POST" action="{{ route('access.users.password', $user) }}" data-submit-once novalidate
              class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            @csrf
            @method('PUT')

            <x-form.section :title="__('access::users.sections.password')" :description="__('access::users.password_reset_warning')">
                <x-form.password name="password" :label="__('access::users.fields.new_password')" :hint="__('access::users.hints.password')" required autocomplete="new-password" />
                <x-form.password name="password_confirmation" :label="__('access::users.fields.password_confirmation')" required autocomplete="new-password" />
            </x-form.section>

            <x-form.footer>
                <x-button icon="lock">{{ __('access::users.actions.reset_password') }}</x-button>
            </x-form.footer>
        </form>

        {{-- Account status --}}
        <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            <h2 class="text-section font-bold text-heading">{{ __('access::users.sections.status') }}</h2>

            @if ($isSelf)
                <x-alert tone="info" class="mt-5">{{ __('access::users.self_status_note') }}</x-alert>
            @elseif ($user->isActive())
                <form method="POST" action="{{ route('access.users.deactivate', $user) }}" data-submit-once novalidate class="mt-5">
                    @csrf
                    <x-alert tone="warning">{{ __('access::users.deactivate_warning') }}</x-alert>

                    <div class="@container mt-5">
                        <div class="grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
                            <x-form.input name="reason" :label="__('access::users.fields.reason')" :hint="__('access::users.hints.deactivate_reason')" required maxlength="500" />
                        </div>
                    </div>

                    <x-form.footer>
                        <x-button variant="danger">{{ __('access::users.actions.deactivate') }}</x-button>
                    </x-form.footer>
                </form>
            @else
                <p class="mt-2 text-body text-muted">
                    {{ __('access::users.fields.deactivated_at') }}:
                    <span class="tabular-nums-ltr">{{ DisplayTime::dateTime($user->deactivated_at) }}</span>
                </p>

                <form method="POST" action="{{ route('access.users.activate', $user) }}" data-submit-once novalidate class="mt-5">
                    @csrf
                    <div class="@container">
                        <div class="grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
                            <x-form.input name="reason" :label="__('access::users.fields.reason')" maxlength="500" />
                        </div>
                    </div>

                    <x-form.footer>
                        <x-button>{{ __('access::users.actions.activate') }}</x-button>
                    </x-form.footer>
                </form>
            @endif
        </section>
    </div>
</x-layouts.app>
