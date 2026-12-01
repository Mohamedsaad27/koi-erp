{{--
    Page header (DESIGN.md §6): optional breadcrumb, title and subtitle on the
    right, main action aligned on the left.
    breadcrumbs: [['label' => '…', 'href' => '…'], ['label' => 'current']]
--}}
@props(['title', 'subtitle' => null, 'breadcrumbs' => []])

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        @if ($breadcrumbs)
            <nav aria-label="{{ __('ui.breadcrumb') }}" class="mb-1">
                <ol class="flex flex-wrap items-center gap-1.5 text-helper text-muted">
                    @foreach ($breadcrumbs as $crumb)
                        <li class="flex items-center gap-1.5">
                            @if (! $loop->first)
                                <span aria-hidden="true">/</span>
                            @endif
                            @if (! empty($crumb['href']) && ! $loop->last)
                                <a href="{{ $crumb['href'] }}" class="hover:text-primary hover:underline">{{ $crumb['label'] }}</a>
                            @else
                                <span @if ($loop->last) aria-current="page" class="text-ink" @endif>{{ $crumb['label'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        <h1 class="text-page-title font-extrabold text-heading">{{ $title }}</h1>

        @if ($subtitle)
            <p class="mt-1 text-body text-muted">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
