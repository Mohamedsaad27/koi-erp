<?php

namespace Tests\Feature\Sales;

use App\Modules\Access\Models\User;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Customers\Enums\CustomerType;
use App\Modules\Customers\Models\Customer;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Inventory\Enums\ReservationStatus;
use App\Modules\Inventory\Models\StockBalance;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Models\StockReservation;
use App\Modules\Purchasing\DTOs\CashPurchaseLine;
use App\Modules\Sales\Actions\ConfirmCodOrder;
use App\Modules\Sales\Actions\RecordCashSale;
use App\Modules\Sales\Actions\RecordCodOrder;
use App\Modules\Sales\DTOs\CashSale;
use App\Modules\Sales\DTOs\CashSaleLine;
use App\Modules\Sales\DTOs\CodOrder;
use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesItem;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderEvent;
use App\Modules\Suppliers\Models\Supplier;
use App\Shared\Audit\AuditLog;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use LogicException;
use Tests\Feature\Purchasing\BuildsCashPurchases;
use Tests\TestCase;

/**
 * Phase 4B-1 manual COD orders: entry (no stock or ledger effect), confirmation
 * with all-or-nothing reservation, awaiting purchase, later reservation and
 * cancellation before dispatch.
 */
class CodOrderTest extends TestCase
{
    use BuildsCashPurchases;
    use RefreshDatabase;

    private FinancialAccount $cashBox;

    private StockLocation $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cashBox = $this->cashBox();
        $this->warehouse = $this->warehouse();
    }

    public function test_operations_staff_record_a_pending_order_without_stock_or_ledger_effect(): void
    {
        $cream = $this->stocked(5, '80');
        $customer = $this->individual();

        $response = $this->actingAs(User::factory()->operations()->create())
            ->post(route('sales.orders.store'), $this->payload($customer->id, [
                ['sku' => strtolower($cream->sku), 'quantity' => '2', 'unit_price' => '150', 'discount' => '20'],
                ['sku' => '', 'quantity' => '', 'unit_price' => '', 'discount' => ''],
            ], shippingFee: '45.50'));

        $order = SalesOrder::query()->sole();
        $response->assertRedirect(route('sales.orders.show', $order))
            ->assertSessionHas('status', __('sales::orders.messages.created'));

        // 2 × 150 − 20 = 280.00 goods + 45.50 shipping = 325.50 to collect.
        $this->assertSame('WO-2026-000001', $order->number);
        $this->assertSame([SalesOrderStatus::Pending, FulfillmentStatus::Unallocated], [$order->status, $order->fulfillment_status]);
        $this->assertSame(['325.50', '45.50', '280.00'], [$order->total, $order->shipping_fee, $order->itemsTotal()]);
        $this->assertSame(['01001234567', 'شارع النصر، المعادي'], [$order->customer_phone, $order->delivery_address]);
        $this->assertNull($order->sale_date);
        $this->assertNull($order->financial_account_id);
        $this->assertNull(SalesItem::query()->sole()->cost_total);

        $this->assertSame(0, StockReservation::query()->count());
        $this->assertSame(0, StockMovement::query()->where('signed_qty', '<', 0)->count());
        $this->assertSame(1, JournalEntry::query()->count(), 'Only the purchase journal exists.');
        $this->assertSame(['created'], SalesOrderEvent::query()->pluck('event')->all());
        $this->assertTrue(AuditLog::query()->where('action', 'sales_order.created')->where('target_id', $order->id)->exists());
    }

    public function test_resubmitting_the_same_form_records_the_order_once(): void
    {
        $payload = $this->payload($this->individual()->id, [['sku' => $this->variant()->sku, 'quantity' => '1', 'unit_price' => '100']]);
        $operations = User::factory()->operations()->create();

        $this->actingAs($operations)->post(route('sales.orders.store'), $payload);
        $this->actingAs($operations)->post(route('sales.orders.store'), $payload)
            ->assertRedirect(route('sales.orders.show', SalesOrder::query()->sole()));
    }

    public function test_form_rules_are_reported_per_field(): void
    {
        $pharmacy = Customer::factory()->create(['type' => CustomerType::Pharmacy]);
        $payload = $this->payload($pharmacy->id, [['sku' => 'NOPE-1', 'quantity' => '1', 'unit_price' => '10']], shippingFee: '5.555');
        $payload['customer_phone'] = '12345';
        $payload['delivery_address'] = '';

        $this->actingAs(User::factory()->operations()->create())
            ->post(route('sales.orders.store'), $payload)
            ->assertSessionHasErrors([
                'customer_id',
                'customer_phone' => __('sales::orders.errors.invalid_phone'),
                'delivery_address',
                'shipping_fee' => __('sales::orders.errors.amount_format'),
                'lines.0.sku' => __('sales::orders.errors.variant_not_selectable'),
            ]);

        $this->assertSame(0, SalesOrder::query()->count());
    }

    public function test_confirming_reserves_every_line_and_blocks_those_units_for_other_sales(): void
    {
        $cream = $this->stocked(5, '80');
        $serum = $this->stocked(3, '40');
        $order = $this->order([new CashSaleLine($cream->sku, 4, '150'), new CashSaleLine($serum->sku, 3, '90')]);

        $this->actingAs(User::factory()->operations()->create())
            ->post(route('sales.orders.confirm', $order))
            ->assertRedirect(route('sales.orders.show', $order))
            ->assertSessionHas('status', __('sales::orders.messages.confirmed_reserved'));

        $order->refresh();
        $this->assertSame([SalesOrderStatus::Confirmed, FulfillmentStatus::Allocated], [$order->status, $order->fulfillment_status]);
        $this->assertNotNull($order->confirmed_at);
        $this->assertSame([[$cream->id, 4], [$serum->id, 3]], StockReservation::query()->where('status', ReservationStatus::Active->value)->orderBy('variant_id')->get()->map(fn ($r) => [$r->variant_id, $r->quantity])->all());
        $this->assertSame([5, 4], $this->balance($cream));
        $this->assertSame(0, StockMovement::query()->where('signed_qty', '<', 0)->count(), 'A reservation is not a stock movement.');
        $this->assertSame(2, JournalEntry::query()->count(), 'Only the two purchase journals exist.');

        // Only one cream unit is still free: a wholesale sale of two is refused.
        try {
            $this->wholesale([new CashSaleLine($cream->sku, 2, '120')]);
            $this->fail('Reserved units were sold.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('STOCK_INSUFFICIENT', $e->errorCode());
        }

        $this->wholesale([new CashSaleLine($cream->sku, 1, '120')]);
        $this->assertSame([4, 4], $this->balance($cream));
    }

    public function test_an_order_short_of_any_line_reserves_nothing_and_waits_for_purchase(): void
    {
        $cream = $this->stocked(5, '80');
        $serum = $this->stocked(1, '40');
        $order = $this->order([new CashSaleLine($cream->sku, 2, '150'), new CashSaleLine($serum->sku, 3, '90')]);
        $operations = User::factory()->operations()->create();

        $this->actingAs($operations)
            ->post(route('sales.orders.confirm', $order))
            ->assertSessionHas('status', __('sales::orders.messages.confirmed_awaiting'));

        $this->assertSame([SalesOrderStatus::Confirmed, FulfillmentStatus::AwaitingStock], [$order->fresh()->status, $order->fresh()->fulfillment_status]);
        $this->assertSame(0, StockReservation::query()->count(), 'All or nothing: the available cream is not held.');
        $this->assertSame([5, 0], $this->balance($cream));

        $this->actingAs($operations)->get(route('sales.orders.needs-purchase'))
            ->assertOk()
            ->assertViewHas('items', fn (array $items) => collect($items)->firstWhere('sku', $serum->sku) === [
                'variant_id' => $serum->id, 'sku' => $serum->sku, 'name' => $serum->displayName(), 'needed' => 3, 'orders' => 1, 'available' => 1, 'shortage' => 2,
            ])
            ->assertSee($order->number);

        // Still short: the retry is refused and nothing changes.
        $this->actingAs($operations)
            ->post(route('sales.orders.reserve', $order))
            ->assertSessionHas('error', __('sales::orders.errors.still_insufficient'));
        $this->assertSame(0, StockReservation::query()->count());

        // After the purchase the whole order is reserved.
        $this->purchase(Supplier::factory()->create(), $this->cashBox, $this->warehouse, [new CashPurchaseLine($serum->sku, 2, '40')], 'INV-'.Str::random(6));

        $this->actingAs($operations)
            ->post(route('sales.orders.reserve', $order))
            ->assertSessionHas('status', __('sales::orders.messages.reserved'));

        $this->assertSame(FulfillmentStatus::Allocated, $order->fresh()->fulfillment_status);
        $this->assertSame([[5, 2], [3, 3]], [$this->balance($cream), $this->balance($serum)]);
        $this->assertSame(['created', 'confirmed', 'reserved'], SalesOrderEvent::query()->orderBy('id')->pluck('event')->all());
    }

    public function test_cancelling_releases_the_reservation_once(): void
    {
        $cream = $this->stocked(5, '80');
        $order = $this->order([new CashSaleLine($cream->sku, 4, '150')]);
        app(ConfirmCodOrder::class)->handle($order);
        $operations = User::factory()->operations()->create();

        $this->actingAs($operations)
            ->post(route('sales.orders.cancel', $order), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($operations)
            ->post(route('sales.orders.cancel', $order), ['reason' => 'العميل اعتذر'])
            ->assertRedirect(route('sales.orders.show', $order))
            ->assertSessionHas('status', __('sales::orders.messages.cancelled'));

        $order->refresh();
        $this->assertSame(SalesOrderStatus::Cancelled, $order->status);
        $this->assertSame([$operations->id, 'العميل اعتذر'], [$order->cancelled_by, $order->cancellation_reason]);
        $this->assertSame(ReservationStatus::Released, StockReservation::query()->sole()->status);
        $this->assertSame([5, 0], $this->balance($cream));
        $this->assertTrue(AuditLog::query()->where('action', 'sales_order.cancelled')->where('target_id', $order->id)->exists());

        $this->actingAs($operations)
            ->post(route('sales.orders.cancel', $order), ['reason' => 'مرة ثانية'])
            ->assertSessionHas('error', __('sales::orders.errors.not_cancellable'));
        $this->actingAs($operations)
            ->post(route('sales.orders.confirm', $order))
            ->assertSessionHas('error', __('sales::orders.errors.not_pending'));

        $this->assertSame([5, 0], $this->balance($cream));
    }

    public function test_a_confirmed_order_cannot_be_confirmed_twice(): void
    {
        $cream = $this->stocked(5, '80');
        $order = $this->order([new CashSaleLine($cream->sku, 2, '150')]);
        app(ConfirmCodOrder::class)->handle($order);

        $this->actingAs(User::factory()->operations()->create())
            ->post(route('sales.orders.confirm', $order))
            ->assertSessionHas('error', __('sales::orders.errors.not_pending'));

        $this->assertSame(1, StockReservation::query()->count());
        $this->assertSame([5, 2], $this->balance($cream));
    }

    public function test_a_purchase_cannot_be_cancelled_while_its_units_are_reserved(): void
    {
        $cream = $this->variant();
        $invoice = $this->purchase(Supplier::factory()->create(), $this->cashBox, $this->warehouse, [new CashPurchaseLine($cream->sku, 5, '20')]);
        app(ConfirmCodOrder::class)->handle($this->order([new CashSaleLine($cream->sku, 3, '50')]));

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('purchasing.invoices.cancel', $invoice), ['reason' => 'خطأ'])
            ->assertSessionHas('error', __('inventory::stock.errors.insufficient_for_reversal'));

        $this->assertTrue($invoice->fresh()->isPosted());
        $this->assertSame([5, 3], $this->balance($cream));
    }

    public function test_order_document_data_cannot_be_edited_and_a_cancelled_order_never_changes(): void
    {
        $order = $this->order([new CashSaleLine($this->stocked(2, '10')->sku, 1, '15')]);

        try {
            $order->total = '1.00';
            $order->save();
            $this->fail('Order total was edited.');
        } catch (LogicException) {
            $order->refresh();
        }

        $order->status = SalesOrderStatus::Cancelled;
        $order->save();

        $this->expectException(LogicException::class);

        $order->status = SalesOrderStatus::Confirmed;
        $order->save();
    }

    public function test_pages_list_and_show_the_order_and_keep_channels_apart(): void
    {
        $cream = $this->stocked(5, '80');
        $customer = $this->individual();
        $order = $this->order([new CashSaleLine($cream->sku, 2, '150')], $customer);
        $sale = $this->wholesale([new CashSaleLine($cream->sku, 1, '120')]);

        $this->get(route('sales.orders.index'))->assertRedirect(route('access.login'));

        $this->actingAs(User::factory()->operations()->create());
        $this->get(route('sales.orders.index'))->assertOk()->assertSee($order->number)->assertDontSee($sale->number);
        $this->get(route('sales.orders.create'))->assertOk()->assertSee($customer->name)
            ->assertViewHas('skuOptions', fn (array $options) => $options[0]['sku'] === $cream->sku && $options[0]['price'] === '150.00' && $options[0]['available'] === 4);
        $this->get(route('sales.orders.show', $order))->assertOk()->assertSee($order->customer_phone)->assertSee('300.00')
            ->assertSee(__('sales::orders.actions.confirm'));

        $this->get(route('sales.orders.show', $sale))->assertNotFound();
        $this->get(route('sales.wholesale.show', $order))->assertNotFound();
        $this->get(route('sales.wholesale.index'))->assertOk()->assertSee($sale->number)->assertDontSee($order->number);
    }

    private function individual(): Customer
    {
        return Customer::factory()->create([
            'type' => CustomerType::Individual,
            'normalized_phone' => '0100'.random_int(1000000, 9999999),
            'address' => 'عنوان مسجل',
        ]);
    }

    private function stocked(int $quantity, string $unitPrice): ProductVariant
    {
        $variant = $this->variant();
        $this->purchase(Supplier::factory()->create(), $this->cashBox, $this->warehouse, [new CashPurchaseLine($variant->sku, $quantity, $unitPrice)], 'INV-'.Str::random(6));

        return $variant;
    }

    /**
     * @param  list<CashSaleLine>  $lines
     */
    private function order(array $lines, ?Customer $customer = null): SalesOrder
    {
        return app(RecordCodOrder::class)->handle(new CodOrder(
            operationKey: (string) Str::uuid(),
            customerId: ($customer ?? $this->individual())->id,
            orderDate: '2026-12-02',
            customerPhone: '01001234567',
            deliveryAddress: 'شارع النصر، المعادي',
            locationId: $this->warehouse->id,
            shippingFee: '0',
            lines: $lines,
        ));
    }

    /**
     * @param  list<CashSaleLine>  $lines
     */
    private function wholesale(array $lines): SalesOrder
    {
        return app(RecordCashSale::class)->handle(new CashSale(
            operationKey: (string) Str::uuid(),
            customerId: Customer::factory()->create()->id,
            saleDate: '2026-12-02',
            financialAccountId: $this->cashBox->id,
            locationId: $this->warehouse->id,
            lines: $lines,
        ));
    }

    /**
     * @return array{0: int, 1: int} on hand and reserved
     */
    private function balance(ProductVariant $variant): array
    {
        $balance = StockBalance::query()->where('variant_id', $variant->id)->where('location_id', $this->warehouse->id)->sole();

        return [$balance->on_hand, $balance->reserved];
    }

    /**
     * @param  list<array<string, string>>  $lines
     * @return array<string, mixed>
     */
    private function payload(int $customerId, array $lines, string $shippingFee = ''): array
    {
        return [
            'operation_key' => (string) Str::uuid(),
            'customer_id' => (string) $customerId,
            'order_date' => '2026-12-02',
            'customer_phone' => '+20 100 123 4567',
            'delivery_address' => 'شارع النصر، المعادي',
            'location_id' => (string) $this->warehouse->id,
            'shipping_fee' => $shippingFee,
            'lines' => $lines,
        ];
    }
}
