@php
    use App\Modules\Sales\Enums\ReturnSettlement;
    use App\Shared\Support\DisplayTime;

    $selectedSettlement = old('settlement', ReturnSettlement::RefundLater->value);
@endphp

<x-layouts.app :title="__('sales::returns.create_title')">
    <x-page-header
        :title="__('sales::returns.create_title')"
        :subtitle="__('sales::returns.create_subtitle')"
        :breadcrumbs="[
            ['label' => __('sales::returns.title'), 'href' => route('sales.returns.index')],
            ['label' => __('sales::returns.create_crumb')],
        ]"
    >
        <x-slot:actions>
            <x-button variant="secondary" icon="arrow-back" :href="$orderUrl">{{ __('ui.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('sales.returns.store') }}" data-submit-once novalidate
          data-confirm="{{ __('sales::returns.notice') }}"
          x-data="{ settlement: @js($selectedSettlement) }" class="space-y-6">
        @csrf
        <input type="hidden" name="operation_key" value="{{ old('operation_key', $operationKey) }}">
        <input type="hidden" name="order_id" value="{{ $order->id }}">

        @if ($errors->hasAny(['operation_key', 'lines', 'order_id']))
            <x-alert tone="danger">{{ $errors->first('operation_key') ?: ($errors->first('lines') ?: $errors->first('order_id')) }}</x-alert>
        @endif

        <x-card :title="__('sales::returns.fields.order')">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.order') }}</dt>
                    <dd class="mt-1"><a href="{{ $orderUrl }}" class="font-bold text-primary underline"><bdi dir="ltr" class="tabular-nums-ltr">{{ $order->number }}</bdi></a></dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.channel') }}</dt>
                    <dd class="mt-1">{{ $order->channel->label() }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::returns.fields.customer') }}</dt>
                    <dd class="mt-1">{{ $order->customer_name }}</dd>
                </div>
                <div>
                    <dt class="text-helper font-bold text-muted">{{ __('sales::wholesale.fields.sale_date') }}</dt>
                    <dd class="mt-1 tabular-nums-ltr">{{ DisplayTime::calendarDate($order->sale_date) }}</dd>
                </div>
            </dl>
        </x-card>

        <x-table>
            <x-slot:toolbar>
                <div>
                    <h2 class="text-section font-bold text-heading">{{ __('sales::returns.sections.lines') }}</h2>
                    <p class="mt-0.5 text-helper text-muted">{{ __('sales::returns.hints.lines') }}</p>
                </div>
            </x-slot:toolbar>

            <x-slot:head>
                <tr>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::returns.fields.variant') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::returns.fields.sold_quantity') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::returns.fields.returned_before') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-end font-bold text-ink">{{ __('sales::returns.fields.returnable') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.saleable_quantity') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink">{{ __('sales::returns.fields.damaged_quantity') }}</th>
                    <th scope="col" class="h-12 px-4 whitespace-nowrap text-start font-bold text-ink sm:px-6">{{ __('sales::returns.fields.damage_reason') }}</th>
                </tr>
            </x-slot:head>

            @foreach ($order->items as $item)
                @php
                    $returnedBefore = $returned[$item->id] ?? 0;
                    $returnable = $item->quantity - $returnedBefore;
                    $base = 'lines.'.$item->id;
                @endphp
                <tr>
                    <td class="px-4 py-3 sm:px-6">
                        <bdi dir="ltr" class="tabular-nums-ltr text-muted">{{ $item->sku }}</bdi>
                        <span class="ms-2">{{ $item->name }}</span>
                    </td>
                    <td class="px-4 py-3 text-end tabular-nums-ltr">{{ $item->quantity }}</td>
                    <td class="px-4 py-3 text-end tabular-nums-ltr">{{ $returnedBefore }}</td>
                    <td class="px-4 py-3 text-end font-bold tabular-nums-ltr">{{ $returnable }}</td>
                    @if ($returnable > 0)
                        <td class="px-4 py-3 align-top">
                            <label for="line-{{ $item->id }}-saleable" class="sr-only">{{ __('sales::returns.fields.saleable_quantity') }} {{ $item->sku }}</label>
                            <input id="line-{{ $item->id }}-saleable" name="lines[{{ $item->id }}][saleable]" type="number" min="0" max="{{ $returnable }}" step="1" dir="ltr"
                                   value="{{ old($base.'.saleable') }}" class="form-control w-28"
                                   @error($base.'.saleable') aria-invalid="true" aria-describedby="line-{{ $item->id }}-saleable-error" @enderror>
                            @error($base.'.saleable')
                                <p id="line-{{ $item->id }}-saleable-error" class="mt-1 text-helper text-danger">{{ $message }}</p>
                            @enderror
                        </td>
                        <td class="px-4 py-3 align-top">
                            <label for="line-{{ $item->id }}-damaged" class="sr-only">{{ __('sales::returns.fields.damaged_quantity') }} {{ $item->sku }}</label>
                            <input id="line-{{ $item->id }}-damaged" name="lines[{{ $item->id }}][damaged]" type="number" min="0" max="{{ $returnable }}" step="1" dir="ltr"
                                   value="{{ old($base.'.damaged') }}" class="form-control w-28"
                                   @error($base.'.damaged') aria-invalid="true" aria-describedby="line-{{ $item->id }}-damaged-error" @enderror>
                            @error($base.'.damaged')
                                <p id="line-{{ $item->id }}-damaged-error" class="mt-1 text-helper text-danger">{{ $message }}</p>
                            @enderror
                        </td>
                        <td class="px-4 py-3 align-top sm:px-6">
                            <label for="line-{{ $item->id }}-reason" class="sr-only">{{ __('sales::returns.fields.damage_reason') }} {{ $item->sku }}</label>
                            <input id="line-{{ $item->id }}-reason" name="lines[{{ $item->id }}][damage_reason]" type="text" maxlength="500"
                                   value="{{ old($base.'.damage_reason') }}" class="form-control min-w-48"
                                   @error($base.'.damage_reason') aria-invalid="true" aria-describedby="line-{{ $item->id }}-reason-error" @enderror>
                            @error($base.'.damage_reason')
                                <p id="line-{{ $item->id }}-reason-error" class="mt-1 text-helper text-danger">{{ $message }}</p>
                            @enderror
                        </td>
                    @else
                        <td class="px-4 py-3 text-muted sm:px-6" colspan="3">{{ __('sales::wholesale.statuses.returned') }}</td>
                    @endif
                </tr>
            @endforeach
        </x-table>

        <section class="w-full rounded-card border border-line bg-surface p-6 shadow-card 2xl:p-8">
            <x-form.section :title="__('sales::returns.sections.header')">
                <x-form.input name="return_date" type="date" :label="__('sales::returns.fields.return_date')"
                              :value="$today" :min="$order->sale_date->toDateString()" :max="$today" ltr required />
                <x-form.input name="reason" :label="__('sales::returns.fields.reason')" required maxlength="500" />
            </x-form.section>

            <x-form.section :title="__('sales::returns.sections.money')" :description="__('sales::returns.hints.settlement')">
                <fieldset class="min-w-0 @3xl:col-span-2" @error('settlement') aria-describedby="settlement-error" @enderror>
                    <legend class="mb-2 font-bold text-ink">{{ __('sales::returns.fields.settlement') }} <span class="text-danger" aria-hidden="true">*</span></legend>
                    <div class="flex flex-col gap-3">
                        @foreach ($settlements as $option)
                            <label class="flex items-start gap-3">
                                <input type="radio" name="settlement" value="{{ $option->value }}" x-model="settlement"
                                       @checked($selectedSettlement === $option->value) class="mt-1 size-4 accent-primary">
                                <span>
                                    {{ $option->label() }}
                                    @if ($option === ReturnSettlement::NotPaid)
                                        <span class="block text-helper text-muted">{{ __('sales::returns.hints.not_paid') }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('settlement')
                        <p id="settlement-error" class="mt-1 text-helper text-danger">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div x-show="settlement === @js(ReturnSettlement::RefundNow->value)" x-cloak class="min-w-0">
                    <x-form.select name="financial_account_id" :label="__('sales::returns.fields.financial_account')" required
                                   :options="['' => '—'] + $treasuryAccounts" />
                </div>
            </x-form.section>

            <x-alert tone="warning" class="mt-6">{{ __('sales::returns.notice') }}</x-alert>

            <x-form.footer>
                <x-button icon="return">{{ __('sales::returns.actions.save') }}</x-button>
                <x-button variant="secondary" :href="$orderUrl">{{ __('ui.actions.cancel') }}</x-button>
            </x-form.footer>
        </section>
    </form>
</x-layouts.app>
