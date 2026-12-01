{{--
    Archive / restore card for master data (archive-only lifecycle).
    active: whether the record is active; archive/restore: POST routes;
    warning: consequence shown before archiving; locked: message shown instead of actions.
--}}
@props(['active', 'archiveRoute', 'restoreRoute', 'warning' => null, 'locked' => null])

<section {{ $attributes->class('w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8') }}>
    <h2 class="text-section font-bold text-heading">{{ __('ui.record_status.title') }}</h2>

    @if ($locked)
        <x-alert tone="info" class="mt-5">{{ $locked }}</x-alert>
    @else
        <form method="POST" action="{{ $active ? $archiveRoute : $restoreRoute }}" data-submit-once novalidate class="mt-5">
            @csrf

            @if ($active)
                <x-alert tone="warning">{{ $warning ?? __('ui.record_status.archive_warning') }}</x-alert>
            @endif

            <div class="@container mt-5">
                <div class="grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
                    <x-form.input name="reason" :label="__('ui.record_status.reason')" :hint="__('ui.record_status.reason_hint')" maxlength="500" />
                </div>
            </div>

            <x-form.footer>
                @if ($active)
                    <x-button variant="danger">{{ __('ui.record_status.archive') }}</x-button>
                @else
                    <x-button>{{ __('ui.record_status.restore') }}</x-button>
                @endif
            </x-form.footer>
        </form>
    @endif
</section>
