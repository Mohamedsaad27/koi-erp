{{-- Guest layout (login, error pages): centered 420px card (DESIGN.md §12). --}}
@props(['title' => null])

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | ' : '' }}{{ __('ui.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center px-4 py-10 antialiased">
    <main class="w-full max-w-[420px]">
        <div class="mb-6 flex flex-col items-center gap-2 text-center">
            <span class="flex size-12 items-center justify-center rounded-card bg-primary text-xl font-extrabold text-white" aria-hidden="true">K</span>
            <p class="text-section font-extrabold text-heading">{{ __('ui.brand') }}</p>
        </div>
        <div class="rounded-card border border-line bg-surface p-6 shadow-card sm:p-8">
            {{ $slot }}
        </div>
    </main>
</body>
</html>
