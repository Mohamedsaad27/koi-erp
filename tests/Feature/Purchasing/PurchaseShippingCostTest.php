<?php

namespace Tests\Feature\Purchasing;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Inventory\Models\CostPool;
use App\Modules\Purchasing\Actions\RecordCashPurchase;
use App\Modules\Purchasing\DTOs\CashPurchase;
use App\Modules\Purchasing\DTOs\CashPurchaseLine;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseItem;
use App\Modules\Suppliers\Models\Supplier;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Optional shipping cost on a cash purchase (owner decision 2026-12-04): a
 * separate expense (6130) paid from the invoice's treasury account, never part
 * of item cost.
 */
class PurchaseShippingCostTest extends TestCase
{
    use BuildsCashPurchases;
    use RefreshDatabase;

    public function test_shipping_cost_is_expensed_and_paid_with_the_invoice_without_changing_item_cost(): void
    {
        $cashBox = $this->cashBox();
        $supplier = Supplier::factory()->create();
        $variant = $this->variant();

        $this->actingAs(User::factory()->operations()->create())
            ->post(route('purchasing.invoices.store'), $this->payload($supplier->id, $cashBox->id, $this->warehouse()->id, ' 75.50 ', [
                ['sku' => $variant->sku, 'quantity' => '10', 'unit_price' => '100'],
            ]))
            ->assertSessionHasNoErrors();

        $invoice = PurchaseInvoice::query()->sole();
        $this->assertSame(['1000.00', '75.50', '1075.50'], [$invoice->total, $invoice->shipping_cost, $invoice->paidTotal()]);

        // Stock and item cost carry the goods only.
        $this->assertSame('100.0000', PurchaseItem::query()->sole()->unit_cost);
        $pool = CostPool::query()->sole();
        $this->assertSame(['1000.0000', '100.0000'], [$pool->active_value, $pool->average_cost]);

        $journal = JournalEntry::query()->with('lines.account')->findOrFail($invoice->journal_entry_id);
        $this->assertSame(
            [
                ['1500', '1000.00', '0.00', $supplier->id],
                ['6130', '75.50', '0.00', $supplier->id],
                [$cashBox->chartAccount->code, '0.00', '1075.50', $supplier->id],
            ],
            $journal->lines->map(fn ($line) => [$line->account->code, $line->debit, $line->credit, $line->supplier_id])->all(),
        );
    }

    public function test_blank_shipping_cost_records_zero_and_posts_no_expense_line(): void
    {
        $cashBox = $this->cashBox();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('purchasing.invoices.store'), $this->payload(Supplier::factory()->create()->id, $cashBox->id, $this->warehouse()->id, '', [
                ['sku' => $this->variant()->sku, 'quantity' => '2', 'unit_price' => '10'],
            ]))
            ->assertSessionHasNoErrors();

        $invoice = PurchaseInvoice::query()->sole();
        $this->assertSame(['0.00', '20.00'], [$invoice->shipping_cost, $invoice->paidTotal()]);
        $this->assertSame(
            ['1500', $cashBox->chartAccount->code],
            JournalEntry::query()->with('lines.account')->sole()->lines->map(fn ($line) => $line->account->code)->all(),
        );
    }

    public function test_invalid_shipping_cost_is_rejected_by_the_form_and_the_action(): void
    {
        $cashBox = $this->cashBox();
        $warehouse = $this->warehouse();
        $supplier = Supplier::factory()->create();
        $variant = $this->variant();
        $owner = User::factory()->owner()->create();

        foreach (['-5', '10.555', 'abc'] as $shippingCost) {
            $this->actingAs($owner)
                ->post(route('purchasing.invoices.store'), $this->payload($supplier->id, $cashBox->id, $warehouse->id, $shippingCost, [
                    ['sku' => $variant->sku, 'quantity' => '1', 'unit_price' => '10'],
                ]))
                ->assertSessionHasErrors(['shipping_cost' => __('purchasing::invoices.errors.amount_format')]);
        }

        $this->actingAs($owner);

        try {
            app(RecordCashPurchase::class)->handle(new CashPurchase(
                operationKey: (string) Str::uuid(),
                supplierId: $supplier->id,
                supplierReference: 'INV-9',
                invoiceDate: '2026-12-01',
                financialAccountId: $cashBox->id,
                locationId: $warehouse->id,
                lines: [new CashPurchaseLine($variant->sku, 1, '10')],
                shippingCost: '-1',
            ));
            $this->fail('A negative shipping cost was accepted.');
        } catch (BusinessRuleException $exception) {
            $this->assertSame('PURCHASE_INVALID_SHIPPING_COST', $exception->errorCode());
        }

        $this->assertSame(0, PurchaseInvoice::query()->count());
    }

    public function test_cancelling_the_invoice_also_reverses_its_shipping_expense(): void
    {
        $cashBox = $this->cashBox();
        $invoice = $this->purchaseWithShipping($cashBox, '40');

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('purchasing.invoices.cancel', $invoice), ['reason' => 'فاتورة خاطئة'])
            ->assertSessionHasNoErrors();

        $reversal = JournalEntry::query()->with('lines.account')->findOrFail($invoice->refresh()->cancellation_journal_id);
        $this->assertSame(
            [['1500', '0.00', '300.00'], ['6130', '0.00', '40.00'], [$cashBox->chartAccount->code, '340.00', '0.00']],
            $reversal->lines->map(fn ($line) => [$line->account->code, $line->debit, $line->credit])->all(),
        );
    }

    public function test_pages_show_the_shipping_cost_and_the_amount_paid(): void
    {
        $invoice = $this->purchaseWithShipping($this->cashBox(), '40');
        $staff = User::factory()->operations()->create();

        $this->actingAs($staff)->get(route('purchasing.invoices.show', $invoice))->assertOk()
            ->assertSeeInOrder([__('purchasing::invoices.fields.items_total'), '300.00', __('purchasing::invoices.fields.shipping_cost'), '40.00', __('purchasing::invoices.fields.paid_total'), '340.00']);

        $this->actingAs($staff)->get(route('purchasing.invoices.print', $invoice))->assertOk()
            ->assertSeeInOrder([__('purchasing::invoices.fields.shipping_cost'), '40.00', __('purchasing::invoices.fields.paid_total'), '340.00']);

        $this->actingAs($staff)->get(route('purchasing.invoices.index'))->assertOk()->assertSee('340.00');
    }

    private function purchaseWithShipping(FinancialAccount $cashBox, string $shippingCost): PurchaseInvoice
    {
        $this->actingAs(User::factory()->owner()->create());

        return app(RecordCashPurchase::class)->handle(new CashPurchase(
            operationKey: (string) Str::uuid(),
            supplierId: Supplier::factory()->create()->id,
            supplierReference: 'INV-1',
            invoiceDate: '2026-12-01',
            financialAccountId: $cashBox->id,
            locationId: $this->warehouse()->id,
            lines: [new CashPurchaseLine($this->variant()->sku, 3, '100')],
            shippingCost: $shippingCost,
        ));
    }

    /**
     * @param  list<array<string, string>>  $lines
     * @return array<string, mixed>
     */
    private function payload(int $supplierId, int $cashBoxId, int $warehouseId, string $shippingCost, array $lines): array
    {
        return [
            'operation_key' => (string) Str::uuid(),
            'supplier_id' => (string) $supplierId,
            'supplier_reference' => 'INV-100',
            'invoice_date' => '2026-12-01',
            'financial_account_id' => (string) $cashBoxId,
            'location_id' => (string) $warehouseId,
            'shipping_cost' => $shippingCost,
            'lines' => $lines,
        ];
    }
}
