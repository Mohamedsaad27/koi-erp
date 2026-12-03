<?php

namespace Tests\Feature\Purchasing;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Inventory\Models\CostPool;
use App\Modules\Inventory\Models\StockBalance;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Purchasing\DTOs\CashPurchaseLine;
use App\Modules\Purchasing\Enums\PurchaseInvoiceStatus;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Suppliers\Models\Supplier;
use App\Shared\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CancelCashPurchaseTest extends TestCase
{
    use BuildsCashPurchases;
    use RefreshDatabase;

    public function test_owner_cancels_a_purchase_and_its_stock_and_journal_are_reversed(): void
    {
        $cashBox = $this->cashBox();
        $warehouse = $this->warehouse();
        $supplier = Supplier::factory()->create();
        $variant = $this->variant();
        $wrong = $this->purchase($supplier, $cashBox, $warehouse, [new CashPurchaseLine($variant->sku, 100, '80')], 'INV-5');
        $this->purchase($supplier, $cashBox, $warehouse, [new CashPurchaseLine($variant->sku, 50, '100')], 'INV-6');

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('purchasing.invoices.cancel', $wrong), ['reason' => 'الكمية خاطئة'])
            ->assertRedirect(route('purchasing.invoices.show', $wrong))
            ->assertSessionHas('status', __('purchasing::invoices.messages.cancelled'));

        $wrong->refresh();
        $this->assertSame(PurchaseInvoiceStatus::Cancelled, $wrong->status);
        $this->assertSame('الكمية خاطئة', $wrong->cancellation_reason);

        // The later purchase alone remains: 50 units at 100.
        $pool = CostPool::query()->sole();
        $this->assertSame([50, '5000.0000', '100.0000'], [$pool->active_qty, $pool->active_value, $pool->average_cost]);
        $this->assertSame(50, StockBalance::query()->sole()->on_hand);

        $reversal = JournalEntry::query()->with('lines')->findOrFail($wrong->cancellation_journal_id);
        $this->assertSame($wrong->journal_entry_id, $reversal->reversal_of_id);
        $this->assertSame(['0.00', '8000.00'], [$reversal->lines[0]->debit, $reversal->lines[0]->credit]);
        $this->assertTrue(AuditLog::query()->where('action', 'purchase_invoice.cancelled')->where('reason', 'الكمية خاطئة')->exists());
    }

    public function test_a_cancelled_supplier_reference_can_be_entered_again(): void
    {
        $cashBox = $this->cashBox();
        $warehouse = $this->warehouse();
        $supplier = Supplier::factory()->create();
        $variant = $this->variant();
        $wrong = $this->purchase($supplier, $cashBox, $warehouse, [new CashPurchaseLine($variant->sku, 1, '10')], 'INV-5');
        $this->actingAs(User::factory()->owner()->create())->post(route('purchasing.invoices.cancel', $wrong), ['reason' => 'سعر خاطئ']);

        $corrected = $this->purchase($supplier, $cashBox, $warehouse, [new CashPurchaseLine($variant->sku, 1, '12')], 'INV-5');

        $this->assertTrue($corrected->isPosted());
        $this->assertSame('12.0000', CostPool::query()->sole()->active_value);
    }

    public function test_operations_staff_cannot_cancel(): void
    {
        $invoice = $this->purchase(Supplier::factory()->create(), $this->cashBox(), $this->warehouse(), [new CashPurchaseLine($this->variant()->sku, 1, '10')]);

        $this->actingAs(User::factory()->operations()->create())
            ->post(route('purchasing.invoices.cancel', $invoice), ['reason' => 'خطأ'])
            ->assertForbidden();

        $this->assertTrue($invoice->fresh()->isPosted());
    }

    public function test_reason_is_required_and_a_second_cancellation_is_refused(): void
    {
        $invoice = $this->purchase(Supplier::factory()->create(), $this->cashBox(), $this->warehouse(), [new CashPurchaseLine($this->variant()->sku, 1, '10')]);
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('purchasing.invoices.cancel', $invoice), ['reason' => ' '])
            ->assertSessionHasErrors('reason');

        $this->actingAs($owner)->post(route('purchasing.invoices.cancel', $invoice), ['reason' => 'خطأ']);
        $this->actingAs($owner)->post(route('purchasing.invoices.cancel', $invoice), ['reason' => 'مرة أخرى'])
            ->assertSessionHas('error', __('purchasing::invoices.errors.not_posted'));

        $this->assertSame(2, JournalEntry::query()->count());
        $this->assertSame(2, StockMovement::query()->count());
    }

    public function test_cancellation_is_refused_after_stock_of_the_invoice_left_the_warehouse(): void
    {
        $warehouse = $this->warehouse();
        $invoice = $this->purchase(Supplier::factory()->create(), $this->cashBox(), $warehouse, [new CashPurchaseLine($this->variant()->sku, 10, '10')]);
        $receipt = StockMovement::query()->sole();

        // No outflow action exists before Phase 4; a raw outflow row stands in for a sale.
        DB::table('stock_movements')->insert([
            'variant_id' => $receipt->variant_id, 'location_id' => $warehouse->id, 'batch_id' => $receipt->batch_id,
            'signed_qty' => -1, 'signed_value' => '-10.0000', 'unit_cost' => '10.0000', 'movement_type' => 'sale_dispatch',
            'source_type' => 'test_sale', 'source_id' => 1, 'operation_key' => 'test_sale:1', 'business_date' => '2026-12-02',
            'created_at' => now(),
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('purchasing.invoices.cancel', $invoice), ['reason' => 'خطأ'])
            ->assertSessionHas('error', __('inventory::stock.errors.consumed_after_receipt'));

        $this->assertTrue($invoice->fresh()->isPosted());
        $this->assertSame(1, JournalEntry::query()->count());
    }

    public function test_stock_pages_show_quantities_costs_and_movements(): void
    {
        $variant = $this->variant();
        $invoice = $this->purchase(Supplier::factory()->create(), $this->cashBox(), $this->warehouse(), [new CashPurchaseLine($variant->sku, 4, '25')]);

        $this->actingAs(User::factory()->operations()->create());
        $this->get(route('inventory.stock.index'))->assertOk()->assertSee($variant->sku)->assertSee('25.0000')->assertSee('100.00');
        $this->get(route('inventory.stock.show', $variant->id))->assertOk()->assertSee($invoice->number)
            ->assertSee(__('inventory::stock.movement_types.purchase_receipt'));
        $this->get(route('inventory.stock.show', 999999))->assertNotFound();

        $this->assertSame(1, PurchaseInvoice::query()->count());
    }
}
