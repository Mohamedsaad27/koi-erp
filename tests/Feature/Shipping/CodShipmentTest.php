<?php

namespace Tests\Feature\Shipping;

use App\Modules\Access\Models\User;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Customers\Enums\CustomerType;
use App\Modules\Customers\Models\Customer;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Inventory\Database\Seeders\SystemLocationsSeeder;
use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Enums\ReservationStatus;
use App\Modules\Inventory\Models\CostPool;
use App\Modules\Inventory\Models\StockBalance;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Models\StockReservation;
use App\Modules\Purchasing\DTOs\CashPurchaseLine;
use App\Modules\Sales\Actions\CancelCodOrder;
use App\Modules\Sales\Actions\ConfirmCodOrder;
use App\Modules\Sales\Actions\RecordCashSale;
use App\Modules\Sales\Actions\RecordCodOrder;
use App\Modules\Sales\DTOs\CashSale;
use App\Modules\Sales\DTOs\CashSaleLine;
use App\Modules\Sales\DTOs\CodOrder;
use App\Modules\Sales\Enums\FulfillmentStatus;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderEvent;
use App\Modules\Shipping\Actions\DispatchShipment;
use App\Modules\Shipping\Actions\RecordShipmentOutcome;
use App\Modules\Shipping\Enums\ShipmentStatus;
use App\Modules\Shipping\Models\Courier;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Policies\ShipmentPolicy;
use App\Modules\Suppliers\Models\Supplier;
use App\Shared\Audit\AuditLog;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use App\Shared\Support\CalendarDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Tests\Feature\Purchasing\BuildsCashPurchases;
use Tests\TestCase;

/**
 * Phase 4B-2 COD shipments: dispatch to transit (1510 / 1500), delivery in full
 * (1400 / 4100 + 4300, 5000 / 1510), failure (no posting), failure then
 * delivery, and goods received back (1500 / 1510, order closed). Ledger
 * balances of 1500 and 1510 reconcile with the cost pools and transit stock
 * after every path (T11, ACCOUNTING_RULES.md §6).
 */
class CodShipmentTest extends TestCase
{
    use BuildsCashPurchases;
    use RefreshDatabase;

    private FinancialAccount $cashBox;

    private StockLocation $warehouse;

    private StockLocation $transit;

    private Courier $courier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cashBox = $this->cashBox();
        $this->seed(SystemLocationsSeeder::class);
        $this->warehouse = $this->warehouse();
        $this->transit = StockLocation::query()->where('type', LocationType::Transit->value)->sole();
        $this->courier = Courier::factory()->create(['name' => 'بوسطة']);
    }

    public function test_t11_dispatch_then_delivery_posts_transit_revenue_and_cost_once(): void
    {
        // Buy 10 at 80 (inventory 800); order 2 × 150 = 300 + shipping 50.
        $cream = $this->stocked(10, '80');
        $order = $this->confirmed([new CashSaleLine($cream->sku, 2, '150')], shippingFee: '50');
        $operations = User::factory()->operations()->create();
        $payload = ['operation_key' => (string) Str::uuid(), 'order_id' => $order->id, 'courier_id' => $this->courier->id, 'tracking_number' => ' TRK-55 '];

        $this->actingAs($operations)->post(route('shipping.shipments.store'), $payload)
            ->assertSessionHas('status', __('shipping::shipments.messages.dispatched'));
        $shipment = Shipment::query()->sole();
        $this->actingAs($operations)->post(route('shipping.shipments.store'), $payload)
            ->assertRedirect(route('shipping.shipments.show', $shipment));

        $this->assertSame([ShipmentStatus::InTransit, '350.00', 'TRK-55', 'SH-'.substr(CalendarDate::today(), 0, 4).'-000001'], [$shipment->status, $shipment->expected_cod, $shipment->tracking_number, $shipment->number]);

        $order->refresh();
        $this->assertSame([SalesOrderStatus::Confirmed, FulfillmentStatus::Shipped], [$order->status, $order->fulfillment_status]);
        $this->assertSame([$this->courier->id, 'بوسطة', '160.00'], [$order->courier_id, $order->courier_name, $order->cost_total]);
        $this->assertSame(['80.0000', '160.00'], [$order->items()->sole()->unit_cost, $order->items()->sole()->cost_total]);
        $this->assertSame([8, 0], $this->balanceAt($cream, $this->warehouse));
        $this->assertSame([2, 0], $this->balanceAt($cream, $this->transit));
        $this->assertSame(ReservationStatus::Consumed, StockReservation::query()->sole()->status);
        $this->assertSame([8, '640.0000'], [CostPool::query()->sole()->active_qty, CostPool::query()->sole()->active_value]);
        $this->assertSame(['1500' => '-160.00', '1510' => '160.00'], $this->journalLines($order->dispatch_journal_id));
        $this->assertLedgerReconciles();

        $today = CalendarDate::today();
        $this->actingAs($operations)->post(route('shipping.shipments.deliver', $shipment), ['delivered_on' => $today])
            ->assertSessionHas('status', __('shipping::shipments.messages.delivered'));
        $this->actingAs($operations)->post(route('shipping.shipments.deliver', $shipment), ['delivered_on' => $today]);

        $order->refresh();
        $this->assertSame([SalesOrderStatus::Completed, FulfillmentStatus::Delivered, $today], [$order->status, $order->fulfillment_status, $order->sale_date->toDateString()]);
        $this->assertSame(
            ['1400' => '350.00', '1510' => '-160.00', '4100' => '-300.00', '4300' => '-50.00', '5000' => '160.00'],
            $this->journalLines($order->journal_entry_id),
        );
        $this->assertSame($this->courier->id, DB::table('journal_lines')->where('journal_entry_id', $order->journal_entry_id)->value('courier_id'));
        $this->assertSame(2, JournalEntry::query()->where('source_type', 'sales_order')->count(), 'Dispatch and delivery, each once.');
        $this->assertSame([0, 0], $this->balanceAt($cream, $this->transit));
        $this->assertSame(ShipmentStatus::Delivered, $shipment->fresh()->status);
        $this->assertSame(['created', 'confirmed', 'dispatched', 'delivered'], SalesOrderEvent::query()->orderBy('id')->pluck('event')->all());
        $this->assertTrue(AuditLog::query()->where('action', 'shipment.delivered')->exists());
        $this->assertLedgerReconciles();
    }

    public function test_failed_goods_received_back_return_at_dispatch_cost_and_close_the_order(): void
    {
        $cream = $this->stocked(10, '80');
        $shipment = $this->dispatched($this->confirmed([new CashSaleLine($cream->sku, 2, '150')]));

        // A later purchase at a higher cost must not change the dispatched cost.
        $this->stocked(0, '0', $cream, 10, '100');

        $outcome = app(RecordShipmentOutcome::class);
        $outcome->failed($shipment, 'العميل لم يرد');
        $this->assertSame([SalesOrderStatus::Confirmed, FulfillmentStatus::Failed], $this->orderState($shipment));
        $this->assertSame(3, JournalEntry::query()->count(), 'Failure posts nothing: two purchases and the dispatch only.');

        $outcome->receivedBack($shipment, 'استلمنا البضاعة من المندوب');
        $outcome->receivedBack($shipment->fresh(), 'تكرار');

        $order = SalesOrder::query()->sole();
        $this->assertSame([SalesOrderStatus::DeliveryFailed, FulfillmentStatus::Returned], [$order->status, $order->fulfillment_status]);
        $this->assertNull($order->sale_date);
        $this->assertNull($order->journal_entry_id);
        $this->assertSame(['1500' => '160.00', '1510' => '-160.00'], $this->journalLines($order->return_journal_id));
        $this->assertSame([20, '1800.0000'], [CostPool::query()->sole()->active_qty, CostPool::query()->sole()->active_value]);
        $this->assertSame([20, 0], $this->balanceAt($cream, $this->warehouse));
        $this->assertSame([0, 0], $this->balanceAt($cream, $this->transit));
        $this->assertSame(1, StockMovement::query()->where('movement_type', 'return_in')->count());
        $this->assertSame(0, DB::table('journal_lines')->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'journal_lines.account_id')->whereIn('chart_of_accounts.code', ['4100', '4300', '5000'])->count());
        $this->assertLedgerReconciles();

        // Closed: no delivery after the goods came back, and the order never changes again.
        $this->assertBusinessRule('SHIPMENT_INVALID_TRANSITION', fn () => $outcome->delivered($shipment->fresh(), CalendarDate::today()));
        try {
            $order->items()->sole()->forceFill(['cost_total' => '1.00'])->save();
            $this->fail('A line cost was changed after it was set at dispatch.');
        } catch (LogicException) {
        }

        $this->expectException(LogicException::class);
        $order->fulfillment_status = FulfillmentStatus::Delivered;
        $order->save();
    }

    public function test_a_failed_shipment_still_with_the_courier_can_be_delivered(): void
    {
        $cream = $this->stocked(4, '50');
        $shipment = $this->dispatched($this->confirmed([new CashSaleLine($cream->sku, 1, '120')]));
        $outcome = app(RecordShipmentOutcome::class);

        $outcome->failed($shipment, 'العنوان غير واضح');
        $outcome->delivered($shipment->fresh(), CalendarDate::today());

        $this->assertSame([SalesOrderStatus::Completed, FulfillmentStatus::Delivered], $this->orderState($shipment));
        $this->assertSame(['1400' => '120.00', '1510' => '-50.00', '4100' => '-120.00', '5000' => '50.00'], $this->journalLines(SalesOrder::query()->sole()->journal_entry_id));
        $this->assertLedgerReconciles();
    }

    public function test_steps_out_of_order_are_refused(): void
    {
        $cream = $this->stocked(5, '80');
        $outcome = app(RecordShipmentOutcome::class);

        // Not confirmed yet: cannot be dispatched.
        $pending = $this->order([new CashSaleLine($cream->sku, 1, '150')]);
        $this->assertBusinessRule('ORDER_NOT_READY_TO_SHIP', fn () => $this->dispatched($pending));
        $this->assertSame(0, Shipment::query()->count());

        $shipment = $this->dispatched($this->confirmed([new CashSaleLine($cream->sku, 2, '150')]));
        $order = SalesOrder::query()->findOrFail($shipment->sales_order_id);

        $this->assertBusinessRule('SHIPMENT_INVALID_TRANSITION', fn () => $outcome->receivedBack($shipment, 'سبب'));
        $this->assertBusinessRule('ORDER_NOT_CANCELLABLE', fn () => app(CancelCodOrder::class)->handle($order, 'سبب'));
        $this->assertBusinessRule('ORDER_INVALID_DELIVERY_DATE', fn () => $outcome->delivered($shipment, '2020-01-01'));
        $this->assertBusinessRule('ORDER_REASON_REQUIRED', fn () => $outcome->failed($shipment, '  '));
        $this->assertSame(ShipmentStatus::InTransit, $shipment->fresh()->status);

        // An archived courier cannot take new shipments.
        $this->courier->status = RecordStatus::Archived;
        $this->courier->save();
        $other = $this->confirmed([new CashSaleLine($cream->sku, 1, '150')]);

        $this->actingAs(User::factory()->operations()->create())
            ->post(route('shipping.shipments.store'), ['operation_key' => (string) Str::uuid(), 'order_id' => $other->id, 'courier_id' => $this->courier->id])
            ->assertSessionHasErrors(['courier_id' => __('shipping::shipments.errors.courier_not_selectable')]);
        $this->assertBusinessRule('SHIPMENT_COURIER_NOT_SELECTABLE', fn () => $this->dispatched($other));
    }

    public function test_a_posting_failure_rolls_back_the_whole_dispatch(): void
    {
        $cream = $this->stocked(5, '80');
        $order = $this->confirmed([new CashSaleLine($cream->sku, 2, '150')]);
        ChartAccount::query()->where('code', '1510')->update(['status' => RecordStatus::Archived->value]);

        $this->assertBusinessRule('JOURNAL_ACCOUNT_NOT_POSTABLE', fn () => $this->dispatched($order));

        $this->assertSame(0, Shipment::query()->count());
        $this->assertSame([SalesOrderStatus::Confirmed, FulfillmentStatus::Allocated], [$order->fresh()->status, $order->fresh()->fulfillment_status]);
        $this->assertNull($order->items()->sole()->cost_total);
        $this->assertSame(ReservationStatus::Active, StockReservation::query()->sole()->status);
        $this->assertSame([5, 2], $this->balanceAt($cream, $this->warehouse));
        $this->assertSame(0, StockMovement::query()->where('location_id', $this->transit->id)->count());
        $this->assertSame('400.0000', CostPool::query()->sole()->active_value);

        ChartAccount::query()->where('code', '1510')->update(['status' => RecordStatus::Active->value]);
        $this->assertSame(ShipmentStatus::InTransit, $this->dispatched($order)->status);
    }

    public function test_transit_movements_do_not_block_an_older_dated_sale_but_dispatch_blocks_older_receipts(): void
    {
        $cream = $this->stocked(5, '80');
        $this->dispatched($this->confirmed([new CashSaleLine($cream->sku, 2, '150')]));

        // The transit-in movement dated today is not a pool receipt.
        $sale = app(RecordCashSale::class)->handle(new CashSale(
            operationKey: (string) Str::uuid(),
            customerId: Customer::factory()->create()->id,
            saleDate: '2026-12-02',
            financialAccountId: $this->cashBox->id,
            locationId: $this->warehouse->id,
            lines: [new CashSaleLine($cream->sku, 1, '120')],
        ));
        $this->assertSame('80.00', $sale->cost_total);

        // The dispatch took goods out of the pool: a receipt dated before it would rewrite that cost.
        $this->assertBusinessRule('STOCK_BACKDATED_RECEIPT', fn () => $this->purchase(Supplier::factory()->create(), $this->cashBox, $this->warehouse, [new CashPurchaseLine($cream->sku, 1, '90')], 'INV-OLD', '2026-12-01'));
    }

    public function test_pages_list_ready_orders_and_show_the_shipment_and_order_courier(): void
    {
        $cream = $this->stocked(5, '80');
        $ready = $this->confirmed([new CashSaleLine($cream->sku, 1, '150')]);
        $operations = User::factory()->operations()->create();

        $this->actingAs($operations)->get(route('shipping.shipments.ready'))->assertOk()->assertSee($ready->number);
        $this->actingAs($operations)->get(route('shipping.shipments.create', ['order' => $ready->id]))->assertOk()->assertSee('بوسطة');
        $this->actingAs($operations)->get(route('sales.orders.show', $ready))->assertOk()->assertSee(route('shipping.shipments.create', ['order' => $ready->id]), false);

        $shipment = $this->dispatched($ready);

        $this->actingAs($operations)->get(route('shipping.shipments.create', ['order' => $ready->id]))->assertRedirect(route('shipping.shipments.show', $shipment));
        $this->actingAs($operations)->get(route('shipping.shipments.index'))->assertOk()->assertSee($shipment->number)->assertSee($ready->customer_name);
        $this->actingAs($operations)->get(route('shipping.shipments.show', $shipment))->assertOk()
            ->assertSee(__('shipping::shipments.actions.deliver'))->assertSee(__('shipping::shipments.actions.fail'))
            ->assertDontSee(__('shipping::shipments.actions.receive'));
        $this->actingAs($operations)->get(route('sales.orders.show', $ready))->assertOk()
            ->assertSee('بوسطة')->assertSee(__('sales::orders.fulfillment.shipped'))->assertDontSee(__('sales::orders.actions.cancel_order'));
        $this->actingAs($operations)->get(route('shipping.shipments.ready'))->assertOk()->assertSee(__('shipping::shipments.ready_empty'));
    }

    public function test_guests_are_sent_to_login_and_inactive_staff_are_refused(): void
    {
        $this->get(route('shipping.shipments.index'))->assertRedirect(route('access.login'));

        $policy = app(ShipmentPolicy::class);
        $this->assertFalse($policy->create(User::factory()->inactive()->create()));
        $this->assertTrue($policy->create(User::factory()->operations()->create()));
    }

    /**
     * @param  list<CashSaleLine>  $lines
     */
    private function order(array $lines, string $shippingFee = '0'): SalesOrder
    {
        return app(RecordCodOrder::class)->handle(new CodOrder(
            operationKey: (string) Str::uuid(),
            customerId: Customer::factory()->create([
                'type' => CustomerType::Individual,
                'normalized_phone' => '0100'.random_int(1000000, 9999999),
                'address' => 'عنوان مسجل',
            ])->id,
            orderDate: '2026-12-02',
            customerPhone: '01001234567',
            deliveryAddress: 'شارع النصر، المعادي',
            locationId: $this->warehouse->id,
            shippingFee: $shippingFee,
            lines: $lines,
        ));
    }

    /**
     * @param  list<CashSaleLine>  $lines
     */
    private function confirmed(array $lines, string $shippingFee = '0'): SalesOrder
    {
        $this->actingAs(User::factory()->operations()->create());

        return app(ConfirmCodOrder::class)->handle($this->order($lines, $shippingFee));
    }

    private function dispatched(SalesOrder $order): Shipment
    {
        return app(DispatchShipment::class)->handle((string) Str::uuid(), $order->id, $this->courier->id, null);
    }

    /**
     * Buys a new variant, or more of an existing one when $variant is given.
     */
    private function stocked(int $quantity, string $unitPrice, ?ProductVariant $variant = null, int $moreQuantity = 0, string $moreUnitPrice = '0'): ProductVariant
    {
        if ($variant !== null) {
            $this->purchase(Supplier::factory()->create(), $this->cashBox, $this->warehouse, [new CashPurchaseLine($variant->sku, $moreQuantity, $moreUnitPrice)], 'INV-'.Str::random(6), CalendarDate::today());

            return $variant;
        }

        $variant = $this->variant();
        $this->purchase(Supplier::factory()->create(), $this->cashBox, $this->warehouse, [new CashPurchaseLine($variant->sku, $quantity, $unitPrice)], 'INV-'.Str::random(6));

        return $variant;
    }

    /**
     * @return array{0: SalesOrderStatus, 1: FulfillmentStatus}
     */
    private function orderState(Shipment $shipment): array
    {
        $order = SalesOrder::query()->findOrFail($shipment->sales_order_id);

        return [$order->status, $order->fulfillment_status];
    }

    /**
     * @return array{0: int, 1: int} on hand and reserved
     */
    private function balanceAt(ProductVariant $variant, StockLocation $location): array
    {
        $balance = StockBalance::query()->where('variant_id', $variant->id)->where('location_id', $location->id)->first();

        return [$balance?->on_hand ?? 0, $balance?->reserved ?? 0];
    }

    /**
     * Signed (debit − credit) amount per account code of one journal; it balances.
     *
     * @return array<string, string>
     */
    private function journalLines(?int $journalId): array
    {
        $this->assertNotNull($journalId);

        $rows = DB::table('journal_lines')
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'journal_lines.account_id')
            ->where('journal_entry_id', $journalId)
            ->selectRaw('chart_of_accounts.code, SUM(journal_lines.debit) - SUM(journal_lines.credit) AS amount')
            ->groupBy('chart_of_accounts.code')
            ->orderBy('chart_of_accounts.code')
            ->pluck('amount', 'code')
            ->map(fn ($amount) => Decimal::money((string) $amount))
            ->all();

        $this->assertSame('0.00', Decimal::money(Decimal::sum(array_values($rows))));

        return $rows;
    }

    /**
     * Owned inventory 1500 equals the cost pools; Inventory in transit 1510
     * equals the value of goods at the transit location.
     */
    private function assertLedgerReconciles(): void
    {
        $ledger = fn (string $code) => Decimal::money((string) DB::table('journal_lines')
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'journal_lines.account_id')
            ->where('chart_of_accounts.code', $code)
            ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) - COALESCE(SUM(journal_lines.credit), 0) AS balance')
            ->value('balance'));

        $this->assertSame(Decimal::money(Decimal::sum(CostPool::query()->pluck('active_value')->all() ?: ['0'])), $ledger('1500'));
        $this->assertSame(
            Decimal::money(Decimal::sum(StockMovement::query()->where('location_id', $this->transit->id)->pluck('signed_value')->all() ?: ['0'])),
            $ledger('1510'),
        );
    }

    private function assertBusinessRule(string $code, callable $callback): void
    {
        try {
            $callback();
            $this->fail("Expected business rule {$code}.");
        } catch (BusinessRuleException $exception) {
            $this->assertSame($code, $exception->errorCode());
        }
    }
}
