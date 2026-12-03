<?php

namespace Tests\Feature\Sales;

use App\Modules\Access\Models\User;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Customers\Enums\CustomerType;
use App\Modules\Customers\Models\Customer;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Inventory\Database\Seeders\SystemLocationsSeeder;
use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Enums\MovementType;
use App\Modules\Inventory\Models\CostPool;
use App\Modules\Inventory\Models\StockBalance;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Purchasing\DTOs\CashPurchaseLine;
use App\Modules\Sales\Actions\CancelCashSale;
use App\Modules\Sales\Actions\ConfirmCodOrder;
use App\Modules\Sales\Actions\PayRefund;
use App\Modules\Sales\Actions\RecordCashSale;
use App\Modules\Sales\Actions\RecordCodOrder;
use App\Modules\Sales\Actions\RecordSalesReturn;
use App\Modules\Sales\DTOs\CashSale;
use App\Modules\Sales\DTOs\CashSaleLine;
use App\Modules\Sales\DTOs\CodOrder;
use App\Modules\Sales\DTOs\RefundPayment;
use App\Modules\Sales\DTOs\SalesReturnEntry;
use App\Modules\Sales\DTOs\SalesReturnEntryLine;
use App\Modules\Sales\Enums\ReturnCondition;
use App\Modules\Sales\Enums\ReturnSettlement;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderEvent;
use App\Modules\Sales\Models\SalesRefund;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnItem;
use App\Modules\Sales\Policies\SalesReturnPolicy;
use App\Modules\Shipping\Actions\DispatchShipment;
use App\Modules\Shipping\Actions\RecordShipmentOutcome;
use App\Modules\Shipping\Models\Courier;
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
 * Phase 4C sales returns and refunds (T17, BR-RET-01..06): one-step receive and
 * inspect, saleable units back at original cost, damaged units written off,
 * refund now / later / not paid (COD refusal), caps on quantity and refund,
 * idempotency, rollback and the cancel-after-return guard. Owned inventory 1500
 * reconciles with the cost pools after every path.
 */
class SalesReturnTest extends TestCase
{
    use BuildsCashPurchases;
    use RefreshDatabase;

    private FinancialAccount $cashBox;

    private StockLocation $warehouse;

    private StockLocation $returnsLocation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cashBox = $this->cashBox();
        $this->seed(SystemLocationsSeeder::class);
        $this->warehouse = $this->warehouse();
        $this->returnsLocation = StockLocation::query()->where('type', LocationType::Returns->value)->sole();
    }

    public function test_wholesale_return_restocks_saleable_writes_off_damaged_and_posts_once(): void
    {
        // Buy 10 at 80; sell 4 × 150 − 10 = 590.00 at cost 320.00.
        $cream = $this->stocked(10, '80');
        $sale = $this->sell([new CashSaleLine($cream->sku, 4, '150', '10')]);
        $item = $sale->items()->sole();
        $operations = User::factory()->operations()->create();
        $today = CalendarDate::today();
        $payload = [
            'operation_key' => (string) Str::uuid(),
            'order_id' => $sale->id,
            'return_date' => $today,
            'settlement' => ReturnSettlement::RefundLater->value,
            'reason' => ' الصيدلية أرجعت جزءًا ',
            'lines' => [$item->id => ['saleable' => '2', 'damaged' => '1', 'damage_reason' => 'عبوة مكسورة']],
        ];

        $this->actingAs($operations)->post(route('sales.returns.store'), $payload)
            ->assertSessionHas('status', __('sales::returns.messages.recorded'));
        $return = SalesReturn::query()->sole();
        $this->actingAs($operations)->post(route('sales.returns.store'), $payload)
            ->assertRedirect(route('sales.returns.show', $return));

        // 2 saleable: 590 × 2/4 = 295.00 at cost 160.00; 1 damaged: 147.50 at cost 80.00.
        $this->assertSame('RT-'.substr($today, 0, 4).'-000001', $return->number);
        $this->assertSame(['442.50', '240.00', '160.00', '80.00', '442.50', '0.00'], [
            $return->total, $return->cost_total, $return->restocked_cost, $return->written_off_cost, $return->refund_due, $return->refunded_total,
        ]);
        $this->assertSame('الصيدلية أرجعت جزءًا', $return->reason);
        $this->assertSame(
            [[ReturnCondition::Saleable, 2, '295.00', '160.00', null], [ReturnCondition::Damaged, 1, '147.50', '80.00', 'عبوة مكسورة']],
            SalesReturnItem::query()->orderBy('id')->get()->map(fn ($line) => [$line->condition, $line->quantity, $line->amount, $line->cost_total, $line->damage_reason])->all(),
        );

        $this->assertSame(['1500' => '160.00', '2300' => '-442.50', '4400' => '442.50', '5000' => '-240.00', '5100' => '80.00'], $this->journalLines($return->journal_entry_id));
        $this->assertSame(1, JournalEntry::query()->where('source_type', 'sales_return')->count());

        $this->assertSame(8, $this->onHand($cream, $this->warehouse));
        $this->assertSame(0, $this->onHand($cream, $this->returnsLocation));
        $this->assertSame([8, '640.0000'], [CostPool::query()->sole()->active_qty, CostPool::query()->sole()->active_value]);
        $this->assertSame(
            [MovementType::SalesReturnRestock, MovementType::SalesReturnDamagedIn, MovementType::SalesReturnWriteOff],
            StockMovement::query()->where('source_type', 'sales_return')->orderBy('id')->pluck('movement_type')->all(),
        );

        $sale->refresh();
        $this->assertSame(SalesOrderStatus::PartiallyReturned, $sale->status);
        $this->assertSame('return_recorded', SalesOrderEvent::query()->where('sales_order_id', $sale->id)->latest('id')->value('event'));
        $this->assertTrue(AuditLog::query()->where('action', 'sales_return.recorded')->where('target_id', $return->id)->exists());
        $this->assertInventoryMatchesLedger();

        // The last unit takes the remainder of value and cost: 590 − 442.50 = 147.50; 320 − 240 = 80.
        $last = $this->returnGoods($sale, [new SalesReturnEntryLine($item->id, 1, 0)]);
        $this->assertSame(['147.50', '80.00'], [$last->total, $last->restocked_cost]);
        $this->assertSame(SalesOrderStatus::Returned, $sale->fresh()->status);
        $this->assertInventoryMatchesLedger();
    }

    public function test_refunds_owed_are_paid_in_parts_and_never_above_the_amount_owed(): void
    {
        $cream = $this->stocked(5, '20');
        $sale = $this->sell([new CashSaleLine($cream->sku, 2, '50')]);
        $return = $this->returnGoods($sale, [new SalesReturnEntryLine($sale->items()->sole()->id, 2, 0)]);
        $owner = User::factory()->owner()->create();
        $today = CalendarDate::today();
        $payload = fn (string $amount) => [
            'operation_key' => (string) Str::uuid(),
            'refund_date' => $today,
            'financial_account_id' => $this->cashBox->id,
            'amount' => $amount,
        ];

        $first = $payload('40');
        $this->actingAs($owner)->post(route('sales.returns.refund', $return), $first)
            ->assertSessionHas('status', __('sales::returns.messages.refunded'));
        $this->actingAs($owner)->post(route('sales.returns.refund', $return), $first);

        $this->assertSame(['40.00', '60.00'], [$return->fresh()->refunded_total, $return->fresh()->refundOutstanding()]);
        $refund = SalesRefund::query()->sole();
        $this->assertSame('RF-'.substr($today, 0, 4).'-000001', $refund->number);
        $this->assertSame([$this->cashBox->chartAccount->code => '-40.00', '2300' => '40.00'], $this->journalLines($refund->journal_entry_id));

        $this->actingAs($owner)->post(route('sales.returns.refund', $return), $payload('60.01'))
            ->assertSessionHas('error', __('sales::returns.errors.amount_above_outstanding'));
        $this->actingAs($owner)->post(route('sales.returns.refund', $return), $payload('0'))
            ->assertSessionHasErrors('amount');

        $this->actingAs($owner)->post(route('sales.returns.refund', $return), $payload('60'));
        $this->assertSame(['100.00', '0.00'], [$return->fresh()->refunded_total, $return->fresh()->refundOutstanding()]);
        $this->assertSame(2, SalesRefund::query()->count());
        $this->assertSame('0.00', $this->ledgerBalance('2300'));
        $this->assertTrue(AuditLog::query()->where('action', 'sales_refund.paid')->exists());
    }

    public function test_t17_saleable_partial_return_after_a_new_purchase_restores_original_cost_and_refunds_now(): void
    {
        // Sold 4 at average 80; then 10 more bought at 110 (pool 6 × 80 + 10 × 110 = 1580).
        $cream = $this->stocked(10, '80');
        $sale = $this->sell([new CashSaleLine($cream->sku, 4, '150')]);
        $this->purchase(Supplier::factory()->create(), $this->cashBox, $this->warehouse, [new CashPurchaseLine($cream->sku, 10, '110')], 'INV-'.Str::random(6), CalendarDate::today());

        $return = $this->returnGoods($sale, [new SalesReturnEntryLine($sale->items()->sole()->id, 1, 0)], ReturnSettlement::RefundNow);

        $this->assertSame(['150.00', '80.00', '150.00', '150.00'], [$return->total, $return->restocked_cost, $return->refund_due, $return->refunded_total]);
        $this->assertSame([17, '1660.0000'], [CostPool::query()->sole()->active_qty, CostPool::query()->sole()->active_value]);
        $this->assertSame('80.0000', StockMovement::query()->where('movement_type', MovementType::SalesReturnRestock->value)->sole()->unit_cost);

        $refund = SalesRefund::query()->sole();
        $this->assertSame([$return->id, '150.00', $this->cashBox->id], [$refund->sales_return_id, $refund->amount, $refund->financial_account_id]);
        $this->assertSame('0.00', $this->ledgerBalance('2300'));
        $this->assertSame('150.00', $this->ledgerBalance('4400'));
        $this->assertInventoryMatchesLedger();
    }

    public function test_quantity_above_delivered_minus_prior_returns_is_rejected_with_no_effect(): void
    {
        $cream = $this->stocked(10, '80');
        $sale = $this->sell([new CashSaleLine($cream->sku, 4, '150')]);
        $item = $sale->items()->sole();
        $this->returnGoods($sale, [new SalesReturnEntryLine($item->id, 3, 0)]);

        $this->actingAs(User::factory()->operations()->create())
            ->post(route('sales.returns.store'), [
                'operation_key' => (string) Str::uuid(),
                'order_id' => $sale->id,
                'return_date' => CalendarDate::today(),
                'settlement' => ReturnSettlement::RefundLater->value,
                'reason' => 'مرة ثانية',
                'lines' => [$item->id => ['saleable' => '1', 'damaged' => '1']],
            ])
            ->assertSessionHasErrors([
                "lines.{$item->id}.saleable" => __('sales::returns.errors.quantity_above_returnable', ['sku' => $item->sku, 'returnable' => 1]),
                "lines.{$item->id}.damage_reason" => __('sales::returns.errors.damage_reason_required'),
            ]);

        $this->assertBusinessRule('RETURN_QUANTITY_ABOVE_RETURNABLE', fn () => $this->returnGoods($sale, [new SalesReturnEntryLine($item->id, 2, 0)]));

        $this->assertSame(1, SalesReturn::query()->count());
        $this->assertSame(9, $this->onHand($cream, $this->warehouse));
        $this->assertSame(1, JournalEntry::query()->where('source_type', 'sales_return')->count());
    }

    public function test_a_sale_with_returns_cannot_be_cancelled_and_a_cancelled_sale_takes_no_return(): void
    {
        $cream = $this->stocked(10, '80');
        $sale = $this->sell([new CashSaleLine($cream->sku, 4, '150')]);
        $this->returnGoods($sale, [new SalesReturnEntryLine($sale->items()->sole()->id, 1, 0)]);

        $this->assertBusinessRule('SALE_HAS_RETURNS', fn () => app(CancelCashSale::class)->handle($sale, 'خطأ'));
        $this->assertSame(7, $this->onHand($cream, $this->warehouse));

        $cancelled = $this->sell([new CashSaleLine($cream->sku, 1, '150')], CalendarDate::today());
        app(CancelCashSale::class)->handle($cancelled, 'خطأ في الإدخال');

        $this->assertBusinessRule('RETURN_ORDER_NOT_RETURNABLE', fn () => $this->returnGoods($cancelled, [new SalesReturnEntryLine($cancelled->items()->sole()->id, 1, 0)]));
        $this->actingAs(User::factory()->operations()->create())
            ->get(route('sales.returns.create', ['order' => $cancelled->id]))->assertNotFound();
    }

    public function test_cod_goods_refused_at_the_door_reduce_the_courier_receivable_and_owe_no_refund(): void
    {
        $courier = Courier::factory()->create();
        $cream = $this->stocked(10, '80');
        $order = $this->deliveredCodOrder($courier, [new CashSaleLine($cream->sku, 2, '150')], shippingFee: '50');

        $return = $this->returnGoods($order, [new SalesReturnEntryLine($order->items()->sole()->id, 1, 0)], ReturnSettlement::NotPaid);

        $this->assertSame(['150.00', '0.00', '0.00'], [$return->total, $return->refund_due, $return->refundOutstanding()]);
        $this->assertSame(['1400' => '-150.00', '1500' => '80.00', '4400' => '150.00', '5000' => '-80.00'], $this->journalLines($return->journal_entry_id));
        $this->assertSame($courier->id, DB::table('journal_lines')->where('journal_entry_id', $return->journal_entry_id)->value('courier_id'));
        // Courier owes 350 − 150 = 200: goods kept plus the shipping charge, which is never refunded.
        $this->assertSame('200.00', $this->ledgerBalance('1400'));
        $this->assertSame('-50.00', $this->ledgerBalance('4300'));
        $this->assertSame(SalesOrderStatus::PartiallyReturned, $order->fresh()->status);
        $this->assertInventoryMatchesLedger();

        $this->assertBusinessRule('REFUND_ABOVE_OUTSTANDING', fn () => app(PayRefund::class)->handle(new RefundPayment((string) Str::uuid(), $return->id, CalendarDate::today(), $this->cashBox->id, '1')));
    }

    public function test_not_paid_is_only_for_cod_and_undelivered_orders_take_no_return(): void
    {
        $cream = $this->stocked(10, '80');
        $sale = $this->sell([new CashSaleLine($cream->sku, 1, '150')]);

        $this->assertBusinessRule('RETURN_SETTLEMENT_NOT_ALLOWED', fn () => $this->returnGoods($sale, [new SalesReturnEntryLine($sale->items()->sole()->id, 1, 0)], ReturnSettlement::NotPaid));
        $this->assertBusinessRule('RETURN_TREASURY_NOT_SELECTABLE', fn () => app(RecordSalesReturn::class)->handle(new SalesReturnEntry(
            (string) Str::uuid(), $sale->id, CalendarDate::today(), ReturnSettlement::RefundNow, null, 'سبب', [new SalesReturnEntryLine($sale->items()->sole()->id, 1, 0)],
        )));

        $this->actingAs(User::factory()->operations()->create());
        $pending = app(RecordCodOrder::class)->handle($this->codOrder([new CashSaleLine($cream->sku, 1, '150')]));
        $this->assertBusinessRule('RETURN_ORDER_NOT_RETURNABLE', fn () => $this->returnGoods($pending, [new SalesReturnEntryLine($pending->items()->sole()->id, 1, 0)]));
        $this->assertSame(0, SalesReturn::query()->count());
    }

    public function test_dates_before_the_sale_or_before_a_later_outflow_are_refused(): void
    {
        $cream = $this->stocked(10, '80');
        $sale = $this->sell([new CashSaleLine($cream->sku, 2, '150')], '2026-12-02');
        $this->sell([new CashSaleLine($cream->sku, 1, '150')], CalendarDate::today());
        $itemId = $sale->items()->sole()->id;

        $this->assertBusinessRule('RETURN_INVALID_DATE', fn () => $this->returnGoods($sale, [new SalesReturnEntryLine($itemId, 1, 0)], date: '2026-12-01'));

        if (CalendarDate::today() > '2026-12-02') {
            // A saleable return would change the average already used by the later sale.
            $this->assertBusinessRule('STOCK_BACKDATED_RETURN', fn () => $this->returnGoods($sale, [new SalesReturnEntryLine($itemId, 1, 0)], date: '2026-12-02'));

            // Damaged units never enter the pool, so the same date is accepted for them.
            $damaged = $this->returnGoods($sale, [new SalesReturnEntryLine($itemId, 0, 1, 'تالف')], date: '2026-12-02');
            $this->assertSame('80.00', $damaged->written_off_cost);
        }

        $this->assertInventoryMatchesLedger();
    }

    public function test_a_damaged_write_off_does_not_block_cancelling_a_later_purchase(): void
    {
        $cream = $this->stocked(10, '80');
        $sale = $this->sell([new CashSaleLine($cream->sku, 2, '150')]);
        $later = $this->purchase(Supplier::factory()->create(), $this->cashBox, $this->warehouse, [new CashPurchaseLine($cream->sku, 5, '90')], 'INV-'.Str::random(6), CalendarDate::today());
        $this->returnGoods($sale, [new SalesReturnEntryLine($sale->items()->sole()->id, 0, 2, 'منتهي الصلاحية')]);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('purchasing.invoices.cancel', $later), ['reason' => 'خطأ'])
            ->assertSessionHas('status');

        $this->assertSame(8, $this->onHand($cream, $this->warehouse));
        $this->assertInventoryMatchesLedger();
    }

    public function test_failure_while_posting_rolls_back_return_stock_refund_and_number(): void
    {
        $cream = $this->stocked(10, '80');
        $sale = $this->sell([new CashSaleLine($cream->sku, 2, '150')]);
        $itemId = $sale->items()->sole()->id;
        ChartAccount::query()->where('code', '4400')->update(['status' => RecordStatus::Archived->value]);

        $this->assertBusinessRule('JOURNAL_ACCOUNT_NOT_POSTABLE', fn () => $this->returnGoods($sale, [new SalesReturnEntryLine($itemId, 1, 1, 'تالف')], ReturnSettlement::RefundNow));

        $this->assertSame([0, 0, 0], [SalesReturn::query()->count(), SalesRefund::query()->count(), StockMovement::query()->where('source_type', 'sales_return')->count()]);
        $this->assertSame(8, $this->onHand($cream, $this->warehouse));
        $this->assertSame(SalesOrderStatus::Completed, $sale->fresh()->status);

        ChartAccount::query()->where('code', '4400')->update(['status' => RecordStatus::Active->value]);
        $this->assertSame('RT-'.substr(CalendarDate::today(), 0, 4).'-000001', $this->returnGoods($sale, [new SalesReturnEntryLine($itemId, 1, 0)])->number);
    }

    public function test_guests_are_sent_to_login_and_inactive_staff_are_refused(): void
    {
        $this->get(route('sales.returns.index'))->assertRedirect(route('access.login'));

        $policy = app(SalesReturnPolicy::class);
        $this->assertFalse($policy->create(User::factory()->inactive()->create()));
        $this->assertTrue($policy->create(User::factory()->operations()->create()));
    }

    public function test_pages_list_and_show_returns_and_hide_cost_and_journal_from_operations(): void
    {
        $cream = $this->stocked(10, '17.25');
        $sale = $this->sell([new CashSaleLine($cream->sku, 3, '40')]);
        $return = $this->returnGoods($sale, [new SalesReturnEntryLine($sale->items()->sole()->id, 1, 0)]);
        $journalUrl = route('finance.journals.show', $return->journal_entry_id);

        $this->actingAs(User::factory()->operations()->create());
        $this->get(route('sales.returns.index'))->assertOk()->assertSee($return->number)->assertSee($sale->number);
        $this->get(route('sales.returns.create', ['order' => $sale->id]))->assertOk()->assertSee($cream->sku)->assertSee(__('sales::returns.settlements.refund_now'))
            ->assertDontSee(__('sales::returns.settlements.not_paid'));
        $this->get(route('sales.returns.show', $return))->assertOk()->assertSee('40.00')->assertDontSee('17.25')->assertDontSee($journalUrl)
            ->assertSee(__('sales::returns.actions.pay_refund'));
        $this->get(route('sales.wholesale.show', $sale))->assertOk()->assertSee($return->number)
            ->assertSee(route('sales.returns.create', ['order' => $sale->id]))
            ->assertDontSee(__('sales::wholesale.actions.cancel_sale'));

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('sales.returns.show', $return))->assertOk()->assertSee($journalUrl)->assertSee('17.25');
    }

    public function test_recorded_returns_and_lines_cannot_be_edited(): void
    {
        $cream = $this->stocked(2, '10');
        $sale = $this->sell([new CashSaleLine($cream->sku, 1, '15')]);
        $return = $this->returnGoods($sale, [new SalesReturnEntryLine($sale->items()->sole()->id, 1, 0)]);

        try {
            $line = SalesReturnItem::query()->sole();
            $line->quantity = 2;
            $line->save();
            $this->fail('A return line was edited.');
        } catch (LogicException) {
        }

        $this->expectException(LogicException::class);
        $return->total = '1.00';
        $return->save();
    }

    /**
     * @param  list<SalesReturnEntryLine>  $lines
     */
    private function returnGoods(SalesOrder $order, array $lines, ReturnSettlement $settlement = ReturnSettlement::RefundLater, ?string $date = null): SalesReturn
    {
        $this->actingAs(User::factory()->operations()->create());

        return app(RecordSalesReturn::class)->handle(new SalesReturnEntry(
            operationKey: (string) Str::uuid(),
            orderId: $order->id,
            returnDate: $date ?? CalendarDate::today(),
            settlement: $settlement,
            financialAccountId: $settlement === ReturnSettlement::RefundNow ? $this->cashBox->id : null,
            reason: 'مرتجع من العميل',
            lines: $lines,
        ));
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
    private function sell(array $lines, string $date = '2026-12-02'): SalesOrder
    {
        return app(RecordCashSale::class)->handle(new CashSale(
            operationKey: (string) Str::uuid(),
            customerId: Customer::factory()->create()->id,
            saleDate: $date,
            financialAccountId: $this->cashBox->id,
            locationId: $this->warehouse->id,
            lines: $lines,
        ));
    }

    /**
     * @param  list<CashSaleLine>  $lines
     */
    private function codOrder(array $lines, string $shippingFee = '0'): CodOrder
    {
        return new CodOrder(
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
        );
    }

    /**
     * @param  list<CashSaleLine>  $lines
     */
    private function deliveredCodOrder(Courier $courier, array $lines, string $shippingFee = '0'): SalesOrder
    {
        $this->actingAs(User::factory()->operations()->create());
        $order = app(ConfirmCodOrder::class)->handle(app(RecordCodOrder::class)->handle($this->codOrder($lines, $shippingFee)));
        $shipment = app(DispatchShipment::class)->handle((string) Str::uuid(), $order->id, $courier->id, null);
        app(RecordShipmentOutcome::class)->delivered($shipment, CalendarDate::today());

        return $order->fresh();
    }

    private function onHand(ProductVariant $variant, StockLocation $location): int
    {
        return (int) StockBalance::query()->where('variant_id', $variant->id)->where('location_id', $location->id)->sum('on_hand');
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

    private function ledgerBalance(string $code): string
    {
        return Decimal::money((string) DB::table('journal_lines')
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'journal_lines.account_id')
            ->where('chart_of_accounts.code', $code)
            ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) - COALESCE(SUM(journal_lines.credit), 0) AS balance')
            ->value('balance'));
    }

    /**
     * Owned inventory 1500 equals the cost pools.
     */
    private function assertInventoryMatchesLedger(): void
    {
        $this->assertSame(Decimal::money(Decimal::sum(CostPool::query()->pluck('active_value')->all() ?: ['0'])), $this->ledgerBalance('1500'));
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
