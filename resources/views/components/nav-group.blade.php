{{--
    Sidebar navigation group (DESIGN.md §5).

    Without a key: a plain caption above its rows. With a key, icon and caption:
    a collapsible group, a header row (icon, caption, chevron at the inline end)
    that opens and closes its nested rows. The group holding the current page
    ($active) renders open. When the desktop sidebar is collapsed to icons, the
    header is hidden and every row shows as an icon so nothing becomes unreachable.
--}}
@props(['caption' => null, 'key' => null, 'icon' => null, 'active' => false])

@if ($key === null)
    <div class="space-y-1">
        @if ($caption)
            <p class="px-3 pt-4 pb-1 text-helper font-bold text-white/45 lg:group-data-[collapsed=true]/sidebar:sr-only">{{ $caption }}</p>
        @endif
        {{ $slot }}
    </div>
@else
    <div class="space-y-1" x-data="navGroup(@js($key), @js((bool) $active))">
        <button type="button" @click="toggle()"
                :aria-expanded="open.toString()" aria-expanded="{{ $active ? 'true' : 'false' }}"
                aria-controls="nav-group-{{ $key }}"
                @class([
                    'flex min-h-[46px] w-full items-center gap-3 rounded-control px-3 text-start text-body transition hover:bg-white/10 hover:text-white',
                    'lg:group-data-[collapsed=true]/sidebar:hidden',
                    'font-bold text-white' => $active,
                    'text-white/75' => ! $active,
                ])>
            <x-icon :name="$icon" class="size-5 shrink-0" />
            <span class="min-w-0 flex-1 truncate">{{ $caption }}</span>
            <x-icon name="chevron-down" class="size-4 shrink-0 transition-transform duration-200 motion-reduce:transition-none"
                    x-bind:class="open && 'rotate-180'" />
        </button>

        <div id="nav-group-{{ $key }}" role="group" aria-label="{{ $caption }}"
             @class(['space-y-1 lg:group-data-[collapsed=true]/sidebar:block', 'hidden' => ! $active])
             :class="{ 'hidden': ! open }">
            {{ $slot }}
        </div>
    </div>
@endif
