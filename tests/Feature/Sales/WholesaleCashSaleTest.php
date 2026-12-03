<?php

namespace Tests\Feature\Sales;

use App\Modules\Access\Models\User;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Customers\Enums\CustomerType;
use App\Modules\Customers\Models\Customer;
use App\Modules\Finance\Enums\JournalStatus;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Inventory\Models\CostPool;
use App\Modules\Inventory\Models\StockBalance;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Purchasing\DTOs\CashPurchaseLine;
use App\Modules\Sales\Actions\RecordCashSale;
use App\Modules\Sales\DTOs\CashSale;
use App\Modules\Sales\DTOs\CashSaleLine;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesItem;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Policies\SalesOrderPolicy;
use App\Modules\Suppliers\Models\Supplier;
use App\Shared\Audit\AuditLog;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Tests\Feature\Purchasing\BuildsCashPurchases;
use Tests\TestCase;

/**
 * Phase 4A wholesale cash sale (T15): stock issue at the moving average, one
 * balanced journal (cash/4200, 5000/1500), idempotency, rollback and voiding.
 */
class WholesaleCashSaleTest extends TestCase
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

    public function test_operations_staff_record_a_wholesale_sale_with_stock_cost_and_journal(): void
    {
        $cream = $this->stocked(10, '80');
        $pharmacy = Customer::factory()->create();

        $response = $this->actingAs(User::factory()->operations()->create())
            ->post(route('sales.wholesale.store'), $this->payload($pharmacy->id, [
                ['sku' => strtolower($cream->sku), 'quantity' => '4', 'unit_price' => '150', 'discount' => '10'],
                ['sku' => '', 'quantity' => '', 'unit_price' => '', 'discount' => ''],
            ]));

        $sale = SalesOrder::query()->sole();
        $response->assertRedirect(route('sales.wholesale.show', $sale))
            ->assertSessionHas('status', __('sales::wholesale.messages.posted'));

        // 4 × 150 − 10 = 590.00 revenue; 4 × 80 = 320.00 cost.
        $this->assertSame('SO-2026-000001', $sale->number);
        $this->assertSame(SalesOrderStatus::Completed, $sale->status);
        $this->assertSame([$pharmacy->name, '590.00', '320.00'], [$sale->customer_name, $sale->total, $sale->cost_total]);
        $this->assertSame(['590.00', '80.0000', '320.00'], [SalesItem::query()->sole()->line_total, SalesItem::query()->sole()->unit_cost, SalesItem::query()->sole()->cost_total]);

        $this->assertSame(6, $this->onHand($cream));
        $pool = CostPool::query()->where('variant_id', $cream->id)->sole();
        $this->assertSame([6, '480.0000'], [$pool->active_qty, $pool->active_value]);
        $this->assertSame(-4, StockMovement::query()->where('source_reference', $sale->number)->sole()->signed_qty);

        $journal = JournalEntry::query()->with('lines.account')->findOrFail($sale->journal_entry_id);
        $this->assertSame(JournalStatus::Posted, $journal->status);
        $this->assertSame(['sales_order', $sale->id, 'cash_sale'], [$journal->source_type, $journal->source_id, $journal->posting_purpose]);
        $this->assertSame(
            [
                [$this->cashBox->chartAccount->code, '590.00', '0.00', $pharmacy->id, $sale->id],
                ['4200', '0.00', '590.00', $pharmacy->id, $sale->id],
                ['5000', '320.00', '0.00', $pharmacy->id, $sale->id],
                ['1500', '0.00', '320.00', $pharmacy->id, $sale->id],
            ],
            $journal->lines->map(fn ($line) => [$line->account->code, $line->debit, $line->credit, $line->customer_id, $line->order_id])->all(),
        );

        $this->assertInventoryMatchesLedger();
        $this->assertTrue(AuditLog::query()->where('action', 'sales_order.posted')->where('target_id', $sale->id)->exists());
    }

    public function test_resubmitting_the_same_form_records_the_sale_once(): void
    {
        $cream = $this->stocked(5, '20');
        $payload = $this->payload(Customer::factory()->create()->id, [['sku' => $cream->sku, 'quantity' => '2', 'unit_price' => '30']]);
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('sales.wholesale.store'), $payload);
        $this->actingAs($owner)->post(route('sales.wholesale.store'), $payload)
            ->assertRedirect(route('sales.wholesale.show', SalesOrder::query()->sole()));

        $this->assertSame(1, JournalEntry::query()->where('source_type', 'sales_order')->count());
        $this->assertSame(3, $this->onHand($cream));
    }

    public function test_quantity_above_free_stock_is_rejected_with_no_effect(): void
    {
        $cream = $this->stocked(3, '20');
        $serum = $this->stocked(5, '10');
        $pharmacy = Customer::factory()->create();

        $this->actingAs(User::factory()->operations()->create())
            ->post(route('sales.wholesale.store'), $this->payload($pharmacy->id, [['sku' => $cream->sku, 'quantity' => '4', 'unit_price' => '30']]))
            ->assertSessionHasErrors(['lines.0.quantity' => __('sales::wholesale.errors.insufficient_stock', ['available' => 3])]);

        // The action re-checks under lock: one short line voids the whole sale.
        try {
            $this->sell($pharmacy, [new CashSaleLine($serum->sku, 2, '15'), new CashSaleLine($cream->sku, 4, '30')]);
            $this->fail('Sale was recorded although stock was short.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('STOCK_INSUFFICIENT', $e->errorCode());
        }

        $this->assertSame(0, SalesOrder::query()->count());
        $this->assertSame([3, 5], [$this->onHand($cream), $this->onHand($serum)]);
        $this->assertSame(0, StockMovement::query()->where('signed_qty', '<', 0)->count());
    }

    public function test_failure_while_posting_rolls_back_sale_stock_and_number(): void
    {
        $cream = $this->stocked(5, '20');
        $pharmacy = Customer::factory()->create();
        ChartAccount::query()->where('code', '4200')->update(['status' => RecordStatus::Archived->value]);

        try {
            $this->sell($pharmacy, [new CashSaleLine($cream->sku, 2, '30')]);
            $this->fail('Sale was recorded although the journal could not be posted.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('JOURNAL_ACCOUNT_NOT_POSTABLE', $e->errorCode());
        }

        $this->assertSame(0, SalesOrder::query()->count());
        $this->assertSame(5, $this->onHand($cream));
        $this->assertSame('100.0000', CostPool::query()->sole()->active_value);
        $this->assertSame(0, JournalEntry::query()->where('source_type', 'sales_order')->count());

        ChartAccount::query()->where('code', '4200')->update(['status' => RecordStatus::Active->value]);
        $this->assertSame('SO-2026-000001', $this->sell($pharmacy, [new CashSaleLine($cream->sku, 2, '30')])->number);
    }

    public function test_the_last_units_take_the_remaining_pool_value(): void
    {
        // Three units worth 10.00: 10.00/3 → 3.33; then 6.67/2 = 3.335 → 3.34 (half-up); the last unit takes the 3.33 left.
        $cream = $this->variant();
        $this->purchase(Supplier::factory()->create(), $this->cashBox, $this->warehouse, [new CashPurchaseLine($cream->sku, 3, '3.34', '0.02')]);
        $pharmacy = Customer::factory()->create();

        $costs = collect([1, 1, 1])->map(fn (int $quantity) => $this->sell($pharmacy, [new CashSaleLine($cream->sku, $quantity, '5')])->cost_total)->all();

        $this->assertSame(['3.33', '3.34', '3.33'], $costs);
        $pool = CostPool::query()->sole();
        $this->assertSame([0, '0.0000'], [$pool->active_qty, $pool->active_value]);
        $this->assertInventoryMatchesLedger();
    }

    public function test_sale_dated_before_a_later_receipt_is_refused(): void
    {
        $cream = $this->stocked(5, '20', '2026-12-02');

        $this->expectExceptionObject(new BusinessRuleException(__('inventory::stock.errors.backdated_issue'), 'STOCK_BACKDATED_ISSUE'));

        $this->sell(Customer::factory()->create(), [new CashSaleLine($cream->sku, 1, '30')], '2026-12-01');
    }

    public function test_cancelling_restores_stock_at_its_cost_and_reverses_the_journal(): void
    {
        $cream = $this->stocked(10, '80');
        $sale = $this->sell(Customer::factory()->create(), [new CashSaleLine($cream->sku, 4, '150')]);
        $operations = User::factory()->operations()->create();

        $this->actingAs($operations)
            ->post(route('sales.wholesale.cancel', $sale), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($operations)
            ->post(route('sales.wholesale.cancel', $sale), ['reason' => 'صيدلية خطأ'])
            ->assertRedirect(route('sales.wholesale.show', $sale))
            ->assertSessionHas('status', __('sales::wholesale.messages.cancelled'));

        $sale->refresh();
        $this->assertSame(SalesOrderStatus::Cancelled, $sale->status);
        $this->assertSame([$operations->id, 'صيدلية خطأ'], [$sale->cancelled_by, $sale->cancellation_reason]);
        $this->assertSame(10, $this->onHand($cream));
        $this->assertSame([10, '800.0000'], [CostPool::query()->sole()->active_qty, CostPool::query()->sole()->active_value]);
        $reversal = JournalEntry::query()->with('lines')->findOrFail($sale->cancellation_journal_id);
        $this->assertSame($sale->journal_entry_id, $reversal->reversal_of_id);
        $this->assertSame(['0.00', '600.00'], [$reversal->lines[0]->debit, $reversal->lines[0]->credit]);
        $this->assertInventoryMatchesLedger();
        $this->assertTrue(AuditLog::query()->where('action', 'sales_order.cancelled')->where('target_id', $sale->id)->exists());

        $this->actingAs($operations)
            ->post(route('sales.wholesale.cancel', $sale), ['reason' => 'مرة ثانية'])
            ->assertSessionHas('error', __('sales::wholesale.errors.not_completed'));

        $this->assertSame(10, $this->onHand($cream));
        $this->assertSame(3, JournalEntry::query()->count());
    }

    public function test_a_purchase_cannot_be_cancelled_after_its_goods_were_sold(): void
    {
        $cream = $this->variant();
        $invoice = $this->purchase(Supplier::factory()->create(), $this->cashBox, $this->warehouse, [new CashPurchaseLine($cream->sku, 5, '20')]);
        $this->sell(Customer::factory()->create(), [new CashSaleLine($cream->sku, 1, '30')], '2026-12-02');

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('purchasing.invoices.cancel', $invoice), ['reason' => 'خطأ'])
            ->assertSessionHas('error', __('inventory::stock.errors.consumed_after_receipt'));

        $this->assertTrue($invoice->fresh()->isPosted());
        $this->assertSame(4, $this->onHand($cream));
    }

    public function test_archived_customers_and_individuals_cannot_be_invoiced(): void
    {
        $cream = $this->stocked(5, '20');
        $archived = Customer::factory()->create(['status' => RecordStatus::Archived]);
        $individual = Customer::factory()->create(['type' => CustomerType::Individual]);

        foreach ([$archived, $individual] as $customer) {
            $this->actingAs(User::factory()->owner()->create())
                ->post(route('sales.wholesale.store'), $this->payload($customer->id, [['sku' => $cream->sku, 'quantity' => '1', 'unit_price' => '30']]))
                ->assertSessionHasErrors('customer_id');
        }

        $this->assertSame(0, SalesOrder::query()->count());
    }

    public function test_guests_are_sent_to_login_and_inactive_staff_are_refused(): void
    {
        $this->get(route('sales.wholesale.create'))->assertRedirect(route('access.login'));

        $policy = app(SalesOrderPolicy::class);
        $this->assertFalse($policy->create(User::factory()->inactive()->create()));
        $this->assertTrue($policy->create(User::factory()->operations()->create()));
    }

    public function test_pages_show_the_sale_and_hide_the_journal_link_from_operations(): void
    {
        $cream = $this->stocked(5, '20');
        $pharmacy = Customer::factory()->create();
        $sale = $this->sell($pharmacy, [new CashSaleLine($cream->sku, 2, '30')]);
        $journalUrl = route('finance.journals.show', $sale->journal_entry_id);

        $this->actingAs(User::factory()->operations()->create());
        $this->get(route('sales.wholesale.index'))->assertOk()->assertSee($sale->number)->assertSee($pharmacy->name);
        $this->get(route('sales.wholesale.create'))->assertOk()->assertSee($pharmacy->name)
            ->assertViewHas('skuOptions', fn (array $options) => $options[0]['sku'] === $cream->sku && $options[0]['available'] === 3 && $options[0]['price'] === '120.00');
        $this->get(route('sales.wholesale.show', $sale))->assertOk()->assertSee('60.00')->assertSee('40.00')->assertDontSee($journalUrl)
            ->assertSee(__('sales::wholesale.actions.cancel_sale'));

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('sales.wholesale.show', $sale))->assertOk()->assertSee($journalUrl);
    }

    public function test_print_page_shows_the_logo_lines_and_total_without_cost(): void
    {
        $cream = $this->stocked(5, '17.25');
        $sale = $this->sell(Customer::factory()->create(['name' => 'صيدلية الطباعة']), [new CashSaleLine($cream->sku, 3, '25')]);

        $this->get(route('sales.wholesale.print', $sale))->assertRedirect(route('access.login'));

        $this->actingAs(User::factory()->operations()->create())
            ->get(route('sales.wholesale.print', $sale))
            ->assertOk()
            ->assertSee('images/koi-logo.png')
            ->assertSee($sale->number)
            ->assertSee('صيدلية الطباعة')
            ->assertSee($cream->sku)
            ->assertSee('75.00')
            ->assertSee(__('sales::wholesale.print.paid_cash'))
            ->assertSee(__('sales::wholesale.print.not_tax_invoice'))
            ->assertDontSee('17.25')
            ->assertDontSee(__('sales::wholesale.print.cancelled_stamp'));
    }

    public function test_recorded_sales_and_lines_cannot_be_edited(): void
    {
        $sale = $this->sell(Customer::factory()->create(), [new CashSaleLine($this->stocked(2, '10')->sku, 1, '15')]);

        $this->expectException(LogicException::class);

        $sale->total = '1.00';
        $sale->save();
    }

    private function stocked(int $quantity, string $unitPrice, string $date = '2026-12-01'): ProductVariant
    {
        $variant = $this->variant();
        $this->purchase(Supplier::factory()->create(), $this->cashBox, $this->warehouse, [new CashPurchaseLine($variant->sku, $quantity, $unitPrice)], 'INV-'.Str::random(6), $date);

        return $variant;
    }

    /**
     * @param  list<CashSaleLine>  $lines
     */
    private function sell(Customer $customer, array $lines, string $date = '2026-12-02'): SalesOrder
    {
        return app(RecordCashSale::class)->handle(new CashSale(
            operationKey: (string) Str::uuid(),
            customerId: $customer->id,
            saleDate: $date,
            financialAccountId: $this->cashBox->id,
            locationId: $this->warehouse->id,
            lines: $lines,
        ));
    }

    private function onHand(ProductVariant $variant): int
    {
        return (int) StockBalance::query()->where('variant_id', $variant->id)->sum('on_hand');
    }

    /**
     * Inventory value in the cost pools equals the Owned inventory (1500) ledger balance.
     */
    private function assertInventoryMatchesLedger(): void
    {
        $poolValue = Decimal::money(Decimal::sum(CostPool::query()->pluck('active_value')->all()));
        $ledger = DB::table('journal_lines')
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'journal_lines.account_id')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('chart_of_accounts.code', '1500')
            ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) - COALESCE(SUM(journal_lines.credit), 0) AS balance')
            ->value('balance');

        $this->assertSame($poolValue, Decimal::money((string) $ledger));
    }

    /**
     * @param  list<array<string, string>>  $lines
     * @return array<string, mixed>
     */
    private function payload(int $customerId, array $lines): array
    {
        return [
            'operation_key' => (string) Str::uuid(),
            'customer_id' => (string) $customerId,
            'sale_date' => '2026-12-02',
            'financial_account_id' => (string) $this->cashBox->id,
            'location_id' => (string) $this->warehouse->id,
            'lines' => $lines,
        ];
    }
}
