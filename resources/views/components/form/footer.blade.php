{{-- Form footer: subtle top border, actions aligned to inline-end (left in RTL). --}}
<div {{ $attributes->class('mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-line pt-5') }}>
    {{ $slot }}
</div>
