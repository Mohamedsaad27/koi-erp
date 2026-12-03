{{--
    Sidebar navigation row (DESIGN.md §5): 46px row, 20px outline icon on the right,
    label beside it. When the sidebar is collapsed (desktop) the label is visually
    hidden but stays the accessible name, and a tooltip shows on hover/focus.

    nested: a row inside a collapsible group. It is indented and shows a small dot
    instead of its icon; the icon comes back when the sidebar is collapsed to icons.
--}}
@props(['href', 'icon', 'active' => false, 'nested' => false])

<a href="{{ $href }}"
   @if ($active) aria-current="page" @endif
   title="{{ trim(strip_tags($slot)) }}"
   {{ $attributes->class([
       'group/link relative flex items-center gap-3 rounded-control px-3 text-body transition',
       'min-h-[46px]' => ! $nested,
       'min-h-11 ms-4 lg:group-data-[collapsed=true]/sidebar:ms-0 lg:group-data-[collapsed=true]/sidebar:min-h-[46px]' => $nested,
       'lg:group-data-[collapsed=true]/sidebar:justify-center lg:group-data-[collapsed=true]/sidebar:px-0',
       'bg-white/15 font-bold text-white' => $active,
       'text-white/75 hover:bg-white/10 hover:text-white' => ! $active,
   ]) }}>
    @if ($active)
        <span class="absolute inset-y-2 start-0 w-1 rounded-full bg-accent" aria-hidden="true"></span>
    @endif
    @if ($nested)
        <span class="flex size-5 shrink-0 items-center justify-center lg:group-data-[collapsed=true]/sidebar:hidden" aria-hidden="true">
            <span @class(['size-1.5 rounded-full', 'bg-white' => $active, 'bg-white/55 group-hover/link:bg-white' => ! $active])></span>
        </span>
        <x-icon :name="$icon" class="hidden size-5 lg:group-data-[collapsed=true]/sidebar:block" />
    @else
        <x-icon :name="$icon" class="size-5" />
    @endif
    <span class="truncate lg:group-data-[collapsed=true]/sidebar:sr-only">{{ $slot }}</span>
</a>
