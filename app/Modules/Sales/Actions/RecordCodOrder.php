<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Customers\Queries\CustomerOptions;
use App\Modules\Inventory\Queries\WarehouseOptions;
use App\Modules\Sales\DTOs\CashSaleLine;
use App\Modules\Sales\DTOs\CodOrder;
use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesChannel;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesItem;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\OrderHistory;
use App\Modules\Sales\Services\SaleLinePricer;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use App\Shared\Numbering\NextNumber;
use App\Shared\Support\CalendarDate;
use App\Shared\Support\EgyptianPhone;
use Brick\Math\BigDecimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Records a website COD order entered by staff (Phase 4B, owner decisions
 * 2026-12-03) as "pending": the customer and delivery snapshot, the lines at the
 * agreed prices and the shipping charge. It has no stock or ledger effect; stock
 * is reserved when the order is confirmed (ConfirmCodOrder) and revenue is
 * recognized only at delivery. Out-of-stock items are allowed.
 *
 * Totals are computed here: total = Σ line totals + shipping charge. Repeating
 * the same operation key returns the original order.
 */
class RecordCodOrder
{
    public const NUMBER_PREFIX = 'WO';

    public function __construct(
        private readonly CustomerOptions $customers,
        private readonly FindVariant $variants,
        private readonly WarehouseOptions $warehouses,
        private readonly SaleLinePricer $pricer,
        private readonly NextNumber $nextNumber,
        private readonly OrderHistory $history,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(CodOrder $order): SalesOrder
    {
        [$phone, $address, $shippingFee] = $this->validateHeader($order);
        $lines = $this->pricer->price($order->lines, 'sales::orders.errors');

        try {
            return DB::transaction(function () use ($order, $lines, $phone, $address, $shippingFee) {
                $existing = $this->findByOperationKey($order->operationKey);

                if ($existing !== null) {
                    return $existing;
                }

                return $this->record($order, $lines, $phone, $address, $shippingFee);
            }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
        } catch (UniqueConstraintViolationException $exception) {
            $existing = $this->findByOperationKey($order->operationKey);

            if ($existing !== null) {
                return $existing;
            }

            throw $exception;
        }
    }

    /**
     * @param  list<array{line: CashSaleLine, total: BigDecimal}>  $lines
     */
    private function record(CodOrder $input, array $lines, string $phone, string $address, BigDecimal $shippingFee): SalesOrder
    {
        $customers = $this->customers->individuals();

        if (! isset($customers[$input->customerId])) {
            $this->reject('customer_not_selectable', 'ORDER_CUSTOMER_NOT_SELECTABLE');
        }

        if (! array_key_exists($input->locationId, $this->warehouses->receivable())) {
            $this->reject('location_not_selectable', 'ORDER_LOCATION_NOT_SELECTABLE');
        }

        $variants = $this->variants->selectableBySkus(array_map(fn (array $row) => $row['line']->sku, $lines));
        $resolved = [];

        foreach ($lines as $row) {
            $variant = $variants[mb_strtoupper(trim($row['line']->sku))] ?? null;

            if ($variant === null) {
                $this->reject('variant_not_selectable', 'ORDER_VARIANT_NOT_SELECTABLE');
            }

            $resolved[] = $row + ['variant' => $variant];
        }

        $total = Decimal::sum([...array_map(fn (array $row) => $row['total'], $lines), $shippingFee]);
        $year = substr($input->orderDate, 0, 4);

        $order = new SalesOrder;
        $order->number = $this->nextNumber->handle('website_order:'.$year, self::NUMBER_PREFIX.'-'.$year.'-');
        $order->channel = SalesChannel::Website;
        $order->customer_id = $input->customerId;
        $order->customer_name = mb_substr($customers[$input->customerId]['name'], 0, 150);
        $order->order_date = $input->orderDate;
        $order->customer_phone = $phone;
        $order->delivery_address = $address;
        $order->location_id = $input->locationId;
        $order->currency = config('koi.money.currency');
        $order->total = Decimal::money($total);
        $order->shipping_fee = Decimal::money($shippingFee);
        $order->cost_total = Decimal::money('0');
        $order->status = SalesOrderStatus::Pending;
        $order->fulfillment_status = FulfillmentStatus::Unallocated;
        $order->notes = $input->notes;
        $order->operation_key = $input->operationKey;
        $order->created_by = Auth::id();
        $order->save();

        foreach ($resolved as $index => $row) {
            $item = new SalesItem;
            $item->sales_order_id = $order->id;
            $item->line_no = $index + 1;
            $item->variant_id = $row['variant']['id'];
            $item->sku = $row['variant']['sku'];
            $item->name = mb_substr($row['variant']['name'], 0, 255);
            $item->quantity = $row['line']->quantity;
            $item->unit_price = Decimal::money($row['line']->unitPrice);
            $item->discount = Decimal::money($row['line']->discount);
            $item->line_total = Decimal::money($row['total']);
            $item->save();
        }

        $this->history->record($order, 'created', null, null);
        $this->audit->handle('sales_order.created', $order, after: $order->auditSnapshot() + ['lines' => count($lines)]);

        return $order;
    }

    /**
     * @return array{0: string, 1: string, 2: BigDecimal}
     */
    private function validateHeader(CodOrder $order): array
    {
        $valid = Str::isUuid($order->operationKey)
            && $order->customerId > 0
            && $order->locationId > 0
            && $order->lines !== []
            && Decimal::isValid($order->shippingFee, Decimal::MONEY_SCALE);

        if (! $valid || Decimal::of($order->shippingFee)->isNegative()) {
            $this->reject('invalid_order', 'ORDER_INVALID');
        }

        if (! CalendarDate::isValid($order->orderDate) || $order->orderDate > CalendarDate::today()) {
            $this->reject('invalid_date', 'ORDER_INVALID_DATE');
        }

        $phone = EgyptianPhone::normalize($order->customerPhone);
        $address = trim($order->deliveryAddress);

        if ($phone === null) {
            $this->reject('invalid_phone', 'ORDER_INVALID_PHONE');
        }

        if ($address === '' || mb_strlen($address) > 500) {
            $this->reject('address_required', 'ORDER_ADDRESS_REQUIRED');
        }

        return [$phone, $address, Decimal::of($order->shippingFee)];
    }

    private function findByOperationKey(string $operationKey): ?SalesOrder
    {
        return SalesOrder::query()->where('operation_key', $operationKey)->first();
    }

    private function reject(string $key, string $code): never
    {
        throw new BusinessRuleException(__('sales::orders.errors.'.$key), $code);
    }
}
