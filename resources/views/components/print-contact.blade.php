{{-- KOI contact details for the footer of printed documents (config koi.contact). --}}
<dl class="shrink-0 text-end">
    <div class="flex justify-end gap-2">
        <dt>{{ __('ui.print_contact.whatsapp') }}:</dt>
        <dd><bdi dir="ltr" class="tabular-nums-ltr">{{ config('koi.contact.whatsapp') }}</bdi></dd>
    </div>
    <div class="mt-1 flex justify-end gap-2">
        <dt>{{ __('ui.print_contact.website') }}:</dt>
        <dd><bdi dir="ltr">{{ config('koi.contact.website') }}</bdi></dd>
    </div>
</dl>
