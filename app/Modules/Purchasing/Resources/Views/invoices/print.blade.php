@php use App\Shared\Support\DisplayTime; @endphp

<x-layouts.print :title="__('purchasing::invoices.show_title', ['number' => $invoice->number])">
    <header class="flex flex-col-reverse items-start justify-between gap-4 border-b-2 border-black pb-5 sm:flex-row sm:gap-6 print:flex-row print:gap-6">
        <div>
            <h1 class="text-page-title font-extrabold">{{ __('purchasing::invoices.print.title') }}</h1>
            <p class="mt-1 text-body">
                {{ __('purchasing::invoices.fields.number') }}:
                <bdi dir="ltr" class="tabular-nums-ltr font-bold">{{ $invoice->number }}</bdi>
            </p>
            @unless ($invoice->isPosted())
                <p class="mt-3 inline-block rounded-control border-2 border-danger px-3 py-1 text-section font-extrabold text-danger">{{ __('purchasing::invoices.print.cancelled_stamp') }}</p>
            @endunless
        </div>
        <img src="{{ asset('images/koi-logo.png') }}" alt="{{ __('ui.logo_alt') }}" class="h-20 w-auto shrink-0 sm:h-24 print:h-24">
    </header>

    <dl class="print-keep mt-5 grid grid-cols-1 gap-x-8 gap-y-3 text-body sm:grid-cols-2 print:grid-cols-2">
        <div class="flex gap-2"><dt class="font-bold">{{ __('purchasing::invoices.fields.supplier') }}:</dt><dd>{{ $supplierName }}</dd></div>
        <div class="flex gap-2"><dt class="font-bold">{{ __('purchasing::invoices.fields.supplier_reference') }}:</dt><dd><bdi dir="ltr">{{ $invoice->supplier_reference }}</bdi></dd></div>
        <div class="flex gap-2"><dt class="font-bold">{{ __('purchasing::invoices.fields.invoice_date') }}:</dt><dd class="tabular-nums-ltr">{{ DisplayTime::calendarDate($invoice->invoice_date) }}</dd></div>
        <div class="flex gap-2"><dt class="font-bold">{{ __('purchasing::invoices.fields.financial_account') }}:</dt><dd>{{ $treasuryName }}</dd></div>
        <div class="flex gap-2"><dt class="font-bold">{{ __('purchasing::invoices.fields.location') }}:</dt><dd>{{ $locationName }}</dd></div>
        <div class="flex gap-2"><dt class="font-bold">{{ __('purchasing::invoices.fields.created_by') }}:</dt><dd>{{ $invoice->creator?->name ?? '—' }}</dd></div>
    </dl>

    <div class="relative mt-6 overflow-x-auto print:overflow-visible">
    <table class="w-full min-w-[34rem] border-collapse text-body print:min-w-0">
        <thead>
            <tr class="border-y-2 border-black">
                <th scope="col" class="px-2 py-2 text-start font-bold">{{ __('purchasing::invoices.fields.line_no') }}</th>
                <th scope="col" class="px-2 py-2 text-start font-bold">{{ __('purchasing::invoices.fields.variant') }}</th>
                <th scope="col" class="px-2 py-2 text-end font-bold">{{ __('purchasing::invoices.fields.quantity') }}</th>
                <th scope="col" class="px-2 py-2 text-end font-bold">{{ __('purchasing::invoices.fields.unit_price') }}</th>
                <th scope="col" class="px-2 py-2 text-end font-bold">{{ __('purchasing::invoices.fields.discount') }}</th>
                <th scope="col" class="px-2 py-2 text-end font-bold">{{ __('purchasing::invoices.fields.line_total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                @php $variant = $variants[$item->variant_id] ?? null; @endphp
                <tr class="border-b border-black/30 align-top">
                    <td class="px-2 py-2 tabular-nums-ltr">{{ $item->line_no }}</td>
                    <td class="px-2 py-2">
                        <span class="block">{{ $variant['name'] ?? '—' }}</span>
                        <bdi dir="ltr" class="text-helper whitespace-nowrap tabular-nums-ltr">{{ $variant['sku'] ?? '' }}</bdi>
                    </td>
                    <td class="px-2 py-2 text-end tabular-nums-ltr">{{ $item->quantity }}</td>
                    <td class="px-2 py-2 text-end"><x-money :amount="$item->unit_price" /></td>
                    <td class="px-2 py-2 text-end">@if ($item->discount !== '0.00')<x-money :amount="$item->discount" />@else — @endif</td>
                    <td class="px-2 py-2 text-end font-bold"><x-money :amount="$item->line_total" /></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="print-keep border-t-2 border-black font-bold">
                <td class="px-2 py-2" colspan="5">{{ __('purchasing::invoices.fields.items_total') }}</td>
                <td class="px-2 py-2 text-end"><x-money :amount="$invoice->total" /></td>
            </tr>
            @if ($invoice->shipping_cost !== '0.00')
                <tr class="print-keep font-bold">
                    <td class="px-2 py-2" colspan="5">{{ __('purchasing::invoices.fields.shipping_cost') }}</td>
                    <td class="px-2 py-2 text-end"><x-money :amount="$invoice->shipping_cost" /></td>
                </tr>
            @endif
            <tr class="print-keep border-t border-black text-section font-extrabold">
                <td class="px-2 py-3" colspan="5">{{ __('purchasing::invoices.fields.paid_total') }}</td>
                <td class="px-2 py-3 text-end"><x-money :amount="$invoice->paidTotal()" /></td>
            </tr>
        </tfoot>
    </table>
    </div>

    @if ($invoice->notes)
        <section class="print-keep mt-6">
            <h2 class="font-bold">{{ __('purchasing::invoices.fields.notes') }}</h2>
            <p class="mt-1 whitespace-pre-line">{{ $invoice->notes }}</p>
        </section>
    @endif

    @unless ($invoice->isPosted())
        <section class="print-keep mt-6 border-t border-black/30 pt-4">
            <p><span class="font-bold">{{ __('purchasing::invoices.fields.cancelled_at') }}:</span> <span class="tabular-nums-ltr">{{ DisplayTime::dateTime($invoice->cancelled_at) }}</span></p>
            <p class="mt-1"><span class="font-bold">{{ __('purchasing::invoices.fields.cancellation_reason') }}:</span> {{ $invoice->cancellation_reason }}</p>
        </section>
    @endunless

    <footer class="print-keep mt-10 flex items-start justify-between gap-6 border-t border-black/30 pt-3 text-helper">
        <div>
            <p>{{ __('purchasing::invoices.print.not_tax_invoice') }}</p>
            <p class="mt-1">{{ __('purchasing::invoices.print.printed_by', ['name' => auth()->user()->name, 'time' => DisplayTime::dateTime(now())]) }}</p>
        </div>
        <x-print-contact />
    </footer>
</x-layouts.print>
