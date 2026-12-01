{{-- Bordered white card (DESIGN.md §4). Optional title/description and footer slot. --}}
@props(['title' => null, 'description' => null, 'padding' => true])

<section {{ $attributes->class(['min-w-0 rounded-card border border-line bg-surface shadow-card']) }}>
    @if ($title)
        <header class="border-b border-line px-6 py-4">
            <h2 class="text-section font-bold text-heading">{{ $title }}</h2>
            @if ($description)
                <p class="mt-0.5 text-helper text-muted">{{ $description }}</p>
            @endif
        </header>
    @endif

    <div @class(['p-6' => $padding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <footer class="border-t border-line px-6 py-4">{{ $footer }}</footer>
    @endisset
</section>
