{{--
    Print layout for documents (DESIGN.md §12): Arabic RTL, Almarai, white A4 page,
    KOI logo header. The toolbar is hidden when printing.
--}}
@props(['title' => null])

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | ' : '' }}{{ __('ui.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas antialiased print:bg-white">
    <div class="flex items-center justify-center gap-3 px-4 py-4 print:hidden">
        <x-button type="button" icon="printer" x-data x-on:click="window.print()">{{ __('ui.actions.print') }}</x-button>
        <x-button type="button" variant="secondary" x-data x-on:click="window.close()">{{ __('ui.actions.close') }}</x-button>
    </div>

    <main class="mx-auto mb-8 w-full max-w-[210mm] bg-white px-6 py-8 text-black shadow-card sm:px-[14mm] print:m-0 print:max-w-none print:p-[14mm] print:box-decoration-clone print:shadow-none">
        {{ $slot }}
    </main>
</body>
</html>
