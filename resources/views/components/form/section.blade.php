{{--
    Grouped form section inside a full-width form card (DESIGN.md §7.1).
    Two equal columns when the available content width is at least 48rem
    (container query, not viewport), one column below. Put "@3xl:col-span-2"
    on a child to span the full row.
--}}
@props(['title', 'description' => null])

<fieldset {{ $attributes->class('@container min-w-0 border-b border-line py-6 first-of-type:pt-0 last-of-type:border-b-0 last-of-type:pb-0') }}>
    <legend class="contents">
        <span class="block text-section font-bold text-heading">{{ $title }}</span>
    </legend>
    @if ($description)
        <p class="mt-0.5 text-helper text-muted">{{ $description }}</p>
    @endif

    <div class="mt-5 grid grid-cols-1 gap-x-6 gap-y-5 @3xl:grid-cols-2">
        {{ $slot }}
    </div>
</fieldset>
