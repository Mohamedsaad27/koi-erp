{{-- Sidebar navigation group with an optional caption (hidden when collapsed). --}}
@props(['caption' => null])

<div class="space-y-1">
    @if ($caption)
        <p class="px-3 pt-4 pb-1 text-helper font-bold text-white/45 lg:group-data-[collapsed=true]/sidebar:sr-only">{{ $caption }}</p>
    @endif
    {{ $slot }}
</div>
