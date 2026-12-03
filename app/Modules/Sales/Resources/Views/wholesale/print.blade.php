@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.print :title="__('sales::wholesale.show_title', ['number' => $sale->number])">
    <header class="flex flex-col-reverse items-start justify-between gap-4 border-b-2 border-black pb-5 sm:flex-row sm:gap-6 print:flex-row print:gap-6">
        <div>
            <h1 class="text-page-title font-extrabold">{{ __('sales::wholesale.print.title') }}</h1>
            <p class="mt-1 text-body">
                {{ __('sales::wholesale.fields.number') }}:
                <bdi dir="ltr" class="tabular-nums-ltr font-bold">{{ $sale->number }}</bdi>
            </p>
            @if ($sale->isCancelled())
                <p class="mt-3 inline-block rounded-control border-2 border-danger px-3 py-1 text-section font-extrabold text-danger">{{ __('sales::wholesale.print.cancelled_stamp') }}</p>
            @endif
        </div>
        <img src="{{ asset('images/koi-logo.png') }}" alt="{{ __('ui.logo_alt') }}" class="h-20 w-auto shrink-0 sm:h-24 print:h-24">
    </header>

    <dl class="print-keep mt-5 grid grid-cols-1 gap-x-8 gap-y-3 text-body sm:grid-cols-2 print:grid-cols-2">
        <div class="flex gap-2"><dt class="font-bold">{{ __('sales::wholesale.fields.customer') }}:</dt><dd>{{ $sale->customer_name }}</dd></div>
        <div class="flex gap-2"><dt class="font-bold">{{ __('sales::wholesale.fields.sale_date') }}:</dt><dd class="tabular-nums-ltr">{{ DisplayTime::calendarDate($sale->sale_date) }}</dd></div>
        <div class="flex gap-2"><dt class="font-bold">{{ __('sales::wholesale.fields.created_by') }}:</dt><dd>{{ $sale->creator?->name ?? '—' }}</dd></div>
    </dl>

    <div class="relative mt-6 overflow-x-auto print:overflow-visible">
    <table class="w-full min-w-[34rem] border-collapse text-body print:min-w-0">
        <thead>
            <tr class="border-y-2 border-black">
                <th scope="col" class="px-2 py-2 text-start font-bold">{{ __('sales::wholesale.fields.line_no') }}</th>
                <th scope="col" class="px-2 py-2 text-start font-bold">{{ __('sales::wholesale.fields.variant') }}</th>
                <th scope="col" class="px-2 py-2 text-end font-bold">{{ __('sales::wholesale.fields.quantity') }}</th>
                <th scope="col" class="px-2 py-2 text-end font-bold">{{ __('sales::wholesale.fields.unit_price') }}</th>
                <th scope="col" class="px-2 py-2 text-end font-bold">{{ __('sales::wholesale.fields.discount') }}</th>
                <th scope="col" class="px-2 py-2 text-end font-bold">{{ __('sales::wholesale.fields.line_total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr class="border-b border-black/30 align-top">
                    <td class="px-2 py-2 tabular-nums-ltr">{{ $item->line_no }}</td>
                    <td class="px-2 py-2">
                        <span class="block">{{ $item->name }}</span>
                        <bdi dir="ltr" class="text-helper whitespace-nowrap tabular-nums-ltr">{{ $item->sku }}</bdi>
                    </td>
                    <td class="px-2 py-2 text-end tabular-nums-ltr">{{ $item->quantity }}</td>
                    <td class="px-2 py-2 text-end"><x-money :amount="$item->unit_price" /></td>
                    <td class="px-2 py-2 text-end">@if ($item->discount !== '0.00')<x-money :amount="$item->discount" />@else — @endif</td>
                    <td class="px-2 py-2 text-end font-bold"><x-money :amount="$item->line_total" /></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="print-keep border-t-2 border-black text-section font-extrabold">
                <td class="px-2 py-3" colspan="5">{{ __('sales::wholesale.fields.total') }}</td>
                <td class="px-2 py-3 text-end"><x-money :amount="$sale->total" /></td>
            </tr>
        </tfoot>
    </table>
    </div>

    @unless ($sale->isCancelled())
        <p class="print-keep mt-4 font-bold">{{ __('sales::wholesale.print.paid_cash') }}</p>
    @endunless

    @if ($sale->notes)
        <section class="print-keep mt-6">
            <h2 class="font-bold">{{ __('sales::wholesale.fields.notes') }}</h2>
            <p class="mt-1 whitespace-pre-line">{{ $sale->notes }}</p>
        </section>
    @endif

    @if ($sale->isCancelled())
        <section class="print-keep mt-6 border-t border-black/30 pt-4">
            <p><span class="font-bold">{{ __('sales::wholesale.fields.cancelled_at') }}:</span> <span class="tabular-nums-ltr">{{ DisplayTime::dateTime($sale->cancelled_at) }}</span></p>
            <p class="mt-1"><span class="font-bold">{{ __('sales::wholesale.fields.cancellation_reason') }}:</span> {{ $sale->cancellation_reason }}</p>
        </section>
    @endif

    <footer class="print-keep mt-10 flex items-start justify-between gap-6 border-t border-black/30 pt-3 text-helper">
        <div>
            <p>{{ __('sales::wholesale.print.not_tax_invoice') }}</p>
            <p class="mt-1">{{ __('sales::wholesale.print.printed_by', ['name' => auth()->user()->name, 'time' => DisplayTime::dateTime(now())]) }}</p>
        </div>
        <x-print-contact />
    </footer>
</x-layouts.print>
