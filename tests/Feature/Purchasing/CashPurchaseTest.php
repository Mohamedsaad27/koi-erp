<?php

namespace Tests\Feature\Purchasing;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Enums\JournalStatus;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Inventory\Models\CostPool;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Purchasing\DTOs\CashPurchaseLine;
use App\Modules\Purchasing\Enums\PurchaseInvoiceStatus;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseItem;
use App\Modules\Purchasing\Policies\PurchaseInvoicePolicy;
use App\Modules\Suppliers\Models\Supplier;
use App\Shared\Audit\AuditLog;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class CashPurchaseTest extends TestCase
{
    use BuildsCashPurchases;
    use RefreshDatabase;

    public function test_operations_staff_record_a_cash_purchase_with_stock_and_journal(): void
    {
        $cashBox = $this->cashBox();
        $warehouse = $this->warehouse();
        $supplier = Supplier::factory()->create();
        $cream = $this->variant();
        $serum = $this->variant();

        $response = $this->actingAs(User::factory()->operations()->create())
            ->post(route('purchasing.invoices.store'), $this->payload($supplier->id, $cashBox->id, $warehouse->id, [
                ['sku' => strtolower($cream->sku), 'quantity' => '10', 'unit_price' => '80.50', 'discount' => '5'],
                ['sku' => $serum->sku, 'quantity' => '3', 'unit_price' => '100', 'discount' => ''],
                ['sku' => '', 'quantity' => '', 'unit_price' => '', 'discount' => ''],
            ]));

        $invoice = PurchaseInvoice::query()->sole();
        $response->assertRedirect(route('purchasing.invoices.show', $invoice))
            ->assertSessionHas('status', __('purchasing::invoices.messages.posted'));

        // 10 × 80.50 − 5 = 800.00; 3 × 100 = 300.00.
        $this->assertSame('PI-2026-000001', $invoice->number);
        $this->assertSame('1100.00', $invoice->total);
        $this->assertSame(PurchaseInvoiceStatus::Posted, $invoice->status);
        $this->assertSame(
            [['800.00', '80.0000'], ['300.00', '100.0000']],
            PurchaseItem::query()->orderBy('line_no')->get()->map(fn (PurchaseItem $item) => [$item->line_total, $item->unit_cost])->all(),
        );

        $this->assertSame('800.0000', CostPool::query()->where('variant_id', $cream->id)->sole()->active_value);
        $this->assertSame(10, CostPool::query()->where('variant_id', $cream->id)->sole()->active_qty);
        $this->assertSame(2, StockMovement::query()->where('source_reference', 'PI-2026-000001')->count());

        $journal = JournalEntry::query()->with('lines.account')->findOrFail($invoice->journal_entry_id);
        $this->assertSame(JournalStatus::Posted, $journal->status);
        $this->assertSame(['purchase_invoice', $invoice->id, 'cash_purchase', '2026-12-01'], [$journal->source_type, $journal->source_id, $journal->posting_purpose, $journal->business_date->toDateString()]);
        $this->assertSame(
            [['1500', '1100.00', '0.00', $supplier->id], [$cashBox->chartAccount->code, '0.00', '1100.00', $supplier->id]],
            $journal->lines->map(fn ($line) => [$line->account->code, $line->debit, $line->credit, $line->supplier_id])->all(),
        );

        $this->assertTrue(AuditLog::query()->where('action', 'purchase_invoice.posted')->where('target_id', $invoice->id)->exists());
    }

    public function test_resubmitting_the_same_form_records_the_invoice_once(): void
    {
        $cashBox = $this->cashBox();
        $warehouse = $this->warehouse();
        $supplier = Supplier::factory()->create();
        $payload = $this->payload($supplier->id, $cashBox->id, $warehouse->id, [['sku' => $this->variant()->sku, 'quantity' => '2', 'unit_price' => '10']]);
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('purchasing.invoices.store'), $payload);
        $this->actingAs($owner)->post(route('purchasing.invoices.store'), $payload)
            ->assertRedirect(route('purchasing.invoices.show', PurchaseInvoice::query()->sole()));

        $this->assertSame(1, JournalEntry::query()->count());
        $this->assertSame(2, CostPool::query()->sole()->active_qty);
    }

    public function test_supplier_reference_is_unique_per_supplier(): void
    {
        // T05: same supplier reference rejected for the same supplier, allowed for another.
        $cashBox = $this->cashBox();
        $warehouse = $this->warehouse();
        $supplier = Supplier::factory()->create();
        $variant = $this->variant();
        $this->purchase($supplier, $cashBox, $warehouse, [new CashPurchaseLine($variant->sku, 1, '10')], 'INV-9');

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('purchasing.invoices.store'), $this->payload($supplier->id, $cashBox->id, $warehouse->id, [['sku' => $variant->sku, 'quantity' => '1', 'unit_price' => '10']], 'INV-9'))
            ->assertSessionHasErrors(['supplier_reference' => __('purchasing::invoices.errors.duplicate_reference')]);

        $this->purchase(Supplier::factory()->create(), $cashBox, $warehouse, [new CashPurchaseLine($variant->sku, 1, '10')], 'INV-9');

        $this->assertSame(2, PurchaseInvoice::query()->count());
    }

    public function test_the_database_blocks_a_duplicate_supplier_reference_that_bypasses_validation(): void
    {
        $cashBox = $this->cashBox();
        $warehouse = $this->warehouse();
        $supplier = Supplier::factory()->create();
        $variant = $this->variant();
        $this->purchase($supplier, $cashBox, $warehouse, [new CashPurchaseLine($variant->sku, 1, '10')], 'INV-9');

        $this->expectExceptionObject(new BusinessRuleException(__('purchasing::invoices.errors.duplicate_reference'), 'PURCHASE_DUPLICATE_REFERENCE'));

        $this->purchase($supplier, $cashBox, $warehouse, [new CashPurchaseLine($variant->sku, 1, '10')], 'INV-9');
    }

    public function test_database_unique_key_covers_posted_invoices_only(): void
    {
        // The concurrent-race backstop: posted + posted collides, cancelled + posted does not.
        $cashBox = $this->cashBox();
        $warehouse = $this->warehouse();
        $supplier = Supplier::factory()->create();
        $row = fn (string $number, string $status) => [
            'number' => $number, 'supplier_id' => $supplier->id, 'supplier_reference' => 'INV-77', 'invoice_date' => '2026-12-01',
            'financial_account_id' => $cashBox->id, 'location_id' => $warehouse->id, 'currency' => 'EGP', 'total' => '10.00',
            'status' => $status, 'operation_key' => (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now(),
        ];

        DB::table('purchase_invoices')->insert($row('PI-T-1', PurchaseInvoiceStatus::Cancelled->value));
        DB::table('purchase_invoices')->insert($row('PI-T-2', PurchaseInvoiceStatus::Posted->value));

        $this->expectException(UniqueConstraintViolationException::class);

        DB::table('purchase_invoices')->insert($row('PI-T-3', PurchaseInvoiceStatus::Posted->value));
    }

    public function test_failure_while_posting_rolls_back_invoice_stock_and_number(): void
    {
        // T08: the journal fails after stock was updated; nothing may remain.
        $cashBox = $this->cashBox();
        $warehouse = $this->warehouse();
        ChartAccount::query()->where('code', '1500')->update(['status' => RecordStatus::Archived->value]);

        try {
            $this->purchase(Supplier::factory()->create(), $cashBox, $warehouse, [new CashPurchaseLine($this->variant()->sku, 5, '20')]);
            $this->fail('Purchase was recorded although the journal could not be posted.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('JOURNAL_ACCOUNT_NOT_POSTABLE', $e->errorCode());
        }

        $this->assertSame(0, PurchaseInvoice::query()->count());
        $this->assertSame(0, StockMovement::query()->count());
        $this->assertSame(0, CostPool::query()->where('active_qty', '>', 0)->count());
        $this->assertSame(0, JournalEntry::query()->count());
    }

    public function test_empty_form_reports_every_required_field(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('purchasing.invoices.store'), [])
            ->assertSessionHasErrors(['operation_key', 'supplier_id', 'supplier_reference', 'invoice_date', 'financial_account_id', 'location_id', 'lines' => __('purchasing::invoices.errors.no_lines')]);

        $this->assertSame(0, PurchaseInvoice::query()->count());
    }

    public function test_line_rules_are_reported_per_line(): void
    {
        $cashBox = $this->cashBox();
        $warehouse = $this->warehouse();
        $variant = $this->variant();
        $archivedVariant = $this->variant();
        $archivedVariant->status = RecordStatus::Archived;
        $archivedVariant->save();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('purchasing.invoices.store'), $this->payload(Supplier::factory()->create()->id, $cashBox->id, $warehouse->id, [
                ['sku' => $variant->sku, 'quantity' => '2', 'unit_price' => '10', 'discount' => '20'],
                ['sku' => $variant->sku, 'quantity' => '1', 'unit_price' => '10.555'],
                ['sku' => $archivedVariant->sku, 'quantity' => '0', 'unit_price' => '0'],
            ]))
            ->assertSessionHasErrors([
                'lines.0.discount' => __('purchasing::invoices.errors.discount_too_large'),
                'lines.1.sku' => __('purchasing::invoices.errors.duplicate_variant'),
                'lines.1.unit_price' => __('purchasing::invoices.errors.amount_format'),
                'lines.2.sku' => __('purchasing::invoices.errors.variant_not_selectable'),
                'lines.2.quantity',
                'lines.2.unit_price' => __('purchasing::invoices.errors.price_positive'),
            ]);

        $this->assertSame(0, PurchaseInvoice::query()->count());
    }

    public function test_future_date_and_archived_treasury_or_supplier_are_rejected(): void
    {
        $cashBox = $this->cashBox();
        $cashBox->status = RecordStatus::Archived;
        $cashBox->save();
        $supplier = Supplier::factory()->archived()->create();
        $payload = $this->payload($supplier->id, $cashBox->id, $this->warehouse()->id, [['sku' => $this->variant()->sku, 'quantity' => '1', 'unit_price' => '10']]);
        $payload['invoice_date'] = now('Africa/Cairo')->addDay()->toDateString();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('purchasing.invoices.store'), $payload)
            ->assertSessionHasErrors([
                'invoice_date' => __('purchasing::invoices.errors.invalid_date'),
                'financial_account_id',
                'supplier_id',
            ]);
    }

    public function test_guests_are_sent_to_login_and_inactive_staff_are_refused(): void
    {
        $this->get(route('purchasing.invoices.create'))->assertRedirect(route('access.login'));

        $policy = app(PurchaseInvoicePolicy::class);
        $this->assertFalse($policy->create(User::factory()->inactive()->create()));
        $this->assertTrue($policy->create(User::factory()->operations()->create()));
    }

    public function test_pages_show_the_invoice_and_hide_the_journal_link_from_operations(): void
    {
        $cashBox = $this->cashBox();
        $invoice = $this->purchase(Supplier::factory()->create(), $cashBox, $this->warehouse(), [new CashPurchaseLine($this->variant()->sku, 2, '10')]);
        $journalUrl = route('finance.journals.show', $invoice->journal_entry_id);

        $this->actingAs(User::factory()->operations()->create());
        $this->get(route('purchasing.invoices.index'))->assertOk()->assertSee($invoice->number);
        $this->get(route('purchasing.invoices.create'))->assertOk()->assertSee($cashBox->name);
        $this->get(route('purchasing.invoices.show', $invoice))->assertOk()->assertSee('20.00')->assertDontSee($journalUrl)
            ->assertDontSee(__('purchasing::invoices.actions.cancel_invoice'));

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('purchasing.invoices.show', $invoice))->assertOk()->assertSee($journalUrl)
            ->assertSee(__('purchasing::invoices.actions.cancel_invoice'));
    }

    public function test_print_page_shows_the_logo_lines_and_total_to_staff_only(): void
    {
        $variant = $this->variant();
        $invoice = $this->purchase(Supplier::factory()->create(['name' => 'مورد الطباعة']), $this->cashBox(), $this->warehouse(), [new CashPurchaseLine($variant->sku, 3, '12.50')]);

        $this->get(route('purchasing.invoices.print', $invoice))->assertRedirect(route('access.login'));

        $this->actingAs(User::factory()->operations()->create())
            ->get(route('purchasing.invoices.print', $invoice))
            ->assertOk()
            ->assertSee('images/koi-logo.png')
            ->assertSee(__('ui.logo_alt'))
            ->assertSee($invoice->number)
            ->assertSee('مورد الطباعة')
            ->assertSee($variant->sku)
            ->assertSee('37.50')
            ->assertSee(__('purchasing::invoices.print.not_tax_invoice'))
            ->assertDontSee(__('purchasing::invoices.print.cancelled_stamp'));
    }

    public function test_line_picker_lists_active_items_with_code_name_and_barcode(): void
    {
        $cream = $this->variant();
        $cream->forceFill(['barcode' => '6223000100011'])->save();
        $archived = $this->variant();
        $archived->forceFill(['status' => RecordStatus::Archived])->save();

        $this->actingAs(User::factory()->operations()->create())
            ->get(route('purchasing.invoices.create'))
            ->assertOk()
            ->assertViewHas('skuOptions', [['sku' => $cream->sku, 'name' => $cream->displayName(), 'barcode' => '6223000100011']])
            ->assertSee(__('ui.line_picker.search'));
    }

    public function test_posted_invoices_and_lines_cannot_be_edited(): void
    {
        $invoice = $this->purchase(Supplier::factory()->create(), $this->cashBox(), $this->warehouse(), [new CashPurchaseLine($this->variant()->sku, 2, '10')]);

        $this->expectException(LogicException::class);

        $invoice->total = '1.00';
        $invoice->save();
    }

    /**
     * @param  list<array<string, string>>  $lines
     * @return array<string, mixed>
     */
    private function payload(int $supplierId, int $cashBoxId, int $warehouseId, array $lines, string $reference = 'INV-100'): array
    {
        return [
            'operation_key' => (string) Str::uuid(),
            'supplier_id' => (string) $supplierId,
            'supplier_reference' => $reference,
            'invoice_date' => '2026-12-01',
            'financial_account_id' => (string) $cashBoxId,
            'location_id' => (string) $warehouseId,
            'lines' => $lines,
        ];
    }
}
