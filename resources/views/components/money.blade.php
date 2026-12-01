{{--
    Money display (DESIGN.md §3, §11): "1,250.00 ج.م". The amount is a decimal
    string formatted without floats; the number is isolated as LTR data.
--}}
@props(['amount'])

<span {{ $attributes->class('whitespace-nowrap') }}><bdi dir="ltr" class="tabular-nums-ltr">{{ \App\Shared\Money\Decimal::display($amount) }}</bdi> {{ __('ui.currency') }}</span>
