{{--
    Sidebar navigation row (DESIGN.md §5): 46px row, 20px outline icon on the right,
    label beside it. When the sidebar is collapsed (desktop) the label is visually
    hidden but stays the accessible name, and a tooltip shows on hover/focus.
--}}
@props(['href', 'icon', 'active' => false])

<a href="{{ $href }}"
   @if ($active) aria-current="page" @endif
   title="{{ trim(strip_tags($slot)) }}"
   {{ $attributes->class([
       'group/link relative flex min-h-[46px] items-center gap-3 rounded-control px-3 text-body transition',
       'lg:group-data-[collapsed=true]/sidebar:justify-center lg:group-data-[collapsed=true]/sidebar:px-0',
       'bg-white/15 font-bold text-white' => $active,
       'text-white/75 hover:bg-white/10 hover:text-white' => ! $active,
   ]) }}>
    @if ($active)
        <span class="absolute inset-y-2 start-0 w-1 rounded-full bg-accent" aria-hidden="true"></span>
    @endif
    <x-icon :name="$icon" class="size-5" />
    <span class="truncate lg:group-data-[collapsed=true]/sidebar:sr-only">{{ $slot }}</span>
</a>
