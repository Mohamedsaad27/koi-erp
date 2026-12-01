{{-- Session feedback (DESIGN.md §10): icon + text, never colour alone. --}}
@if (session('status'))
    <x-alert tone="success" class="mb-6">{{ session('status') }}</x-alert>
@endif

@if (session('error'))
    <x-alert tone="danger" class="mb-6">{{ session('error') }}</x-alert>
@endif
