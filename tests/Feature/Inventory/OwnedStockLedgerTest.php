<?php

namespace Tests\Feature\Inventory;

use App\Modules\Access\Models\User;
use App\Modules\Inventory\Actions\CreateStockLocation;
use App\Modules\Inventory\Actions\ReceiveOwnedStock;
use App\Modules\Inventory\Actions\ReverseOwnedReceipt;
use App\Modules\Inventory\DTOs\StockReceipt;
use App\Modules\Inventory\DTOs\StockReceiptLine;
use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Models\CostPool;
use App\Modules\Inventory\Models\StockBalance;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Suppliers\Actions\SaveSupplierOffer;
use App\Modules\Suppliers\Models\Supplier;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Purchasing\BuildsCashPurchases;
use Tests\TestCase;

class OwnedStockLedgerTest extends TestCase
{
    use BuildsCashPurchases;
    use RefreshDatabase;

    public function test_receipts_build_the_moving_weighted_average(): void
    {
        // T06: buy 100 @ 80 then 50 @ 100 → 150 units, 13000 value, average 86.6667.
        $this->actingAs(User::factory()->owner()->create());
        $warehouse = $this->warehouse();
        $variant = $this->variant();

        $this->receive($warehouse, 1, [new StockReceiptLine($variant->id, 100, '8000.00')]);
        $this->receive($warehouse, 2, [new StockReceiptLine($variant->id, 50, '5000.00')]);

        $pool = CostPool::query()->where('variant_id', $variant->id)->sole();
        $this->assertSame(150, $pool->active_qty);
        $this->assertSame('13000.0000', $pool->active_value);
        $this->assertSame('86.6667', $pool->average_cost);
        $this->assertSame(150, StockBalance::query()->where('variant_id', $variant->id)->sole()->on_hand);

        $movements = StockMovement::query()->orderBy('id')->get();
        $this->assertSame([100, 50], $movements->pluck('signed_qty')->all());
        $this->assertSame(['80.0000', '100.0000'], $movements->pluck('unit_cost')->all());
    }

    public function test_repeating_a_receipt_for_the_same_source_changes_nothing(): void
    {
        $warehouse = $this->warehouse();
        $variant = $this->variant();

        $first = $this->receive($warehouse, 7, [new StockReceiptLine($variant->id, 10, '100.00')]);
        $second = $this->receive($warehouse, 7, [new StockReceiptLine($variant->id, 10, '100.00')]);

        $this->assertSame($first[0]->id, $second[0]->id);
        $this->assertSame(1, StockMovement::query()->count());
        $this->assertSame(10, CostPool::query()->sole()->active_qty);
    }

    public function test_only_an_active_internal_location_receives_owned_stock(): void
    {
        $supplierLocation = app(CreateStockLocation::class)->handle('عند المورد', LocationType::Supplier, Supplier::factory()->create()->id);
        $archived = $this->warehouse();
        $archived->status = RecordStatus::Archived;
        $archived->save();

        foreach ([$supplierLocation, $archived] as $location) {
            try {
                $this->receive($location, 1, [new StockReceiptLine($this->variant()->id, 1, '10')]);
                $this->fail('Receipt into a non-receivable location was accepted.');
            } catch (BusinessRuleException $e) {
                $this->assertSame('STOCK_LOCATION_NOT_RECEIVABLE', $e->errorCode());
            }
        }

        $this->assertSame(0, StockMovement::query()->count());
    }

    /**
     * @return array<string, array{0: int, 1: string, 2: bool}>
     */
    public static function invalidLines(): array
    {
        return [
            'zero quantity' => [0, '10.00', false],
            'zero value' => [1, '0', false],
            'more than four decimals' => [1, '1.00001', false],
            'same variant twice' => [1, '10.00', true],
        ];
    }

    #[DataProvider('invalidLines')]
    public function test_invalid_receipt_lines_are_rejected(int $quantity, string $value, bool $duplicate): void
    {
        $variant = $this->variant();
        $lines = [new StockReceiptLine($variant->id, $quantity, $value)];

        if ($duplicate) {
            $lines[] = new StockReceiptLine($variant->id, $quantity, $value);
        }

        $this->expectExceptionObject(new BusinessRuleException(__('inventory::stock.errors.invalid_receipt'), 'STOCK_INVALID_RECEIPT'));

        $this->receive($this->warehouse(), 1, $lines);
    }

    public function test_reversal_removes_exactly_the_receipt_even_after_a_later_receipt(): void
    {
        $warehouse = $this->warehouse();
        $variant = $this->variant();
        $this->receive($warehouse, 1, [new StockReceiptLine($variant->id, 100, '8000.00')]);
        $this->receive($warehouse, 2, [new StockReceiptLine($variant->id, 50, '5000.00')]);

        app(ReverseOwnedReceipt::class)->handle('test_document', 1, '2026-12-02', 'خطأ في الكمية');

        $pool = CostPool::query()->sole();
        $this->assertSame(50, $pool->active_qty);
        $this->assertSame('5000.0000', $pool->active_value);
        $this->assertSame('100.0000', $pool->average_cost);

        $reversal = StockMovement::query()->latest('id')->first();
        $this->assertSame(-100, $reversal->signed_qty);
        $this->assertSame('-8000.0000', $reversal->signed_value);
        $this->assertSame('خطأ في الكمية', $reversal->reason);
    }

    public function test_reversing_the_last_receipt_empties_the_pool(): void
    {
        $warehouse = $this->warehouse();
        $variant = $this->variant();
        $this->receive($warehouse, 1, [new StockReceiptLine($variant->id, 3, '100.00')]);

        $reverse = app(ReverseOwnedReceipt::class);
        $reverse->handle('test_document', 1, '2026-12-02', 'إلغاء');
        $again = $reverse->handle('test_document', 1, '2026-12-02', 'إلغاء');

        $pool = CostPool::query()->sole();
        $this->assertSame([0, '0.0000', '0.0000'], [$pool->active_qty, $pool->active_value, $pool->average_cost]);
        $this->assertSame(0, StockBalance::query()->sole()->on_hand);
        $this->assertCount(1, $again);
        $this->assertSame(2, StockMovement::query()->count());
    }

    public function test_reversal_is_refused_once_stock_left_after_the_receipt(): void
    {
        $warehouse = $this->warehouse();
        $variant = $this->variant();
        $movement = $this->receive($warehouse, 1, [new StockReceiptLine($variant->id, 10, '100.00')])[0];

        // No outflow action exists before Phase 4; a raw outflow row stands in for a sale.
        DB::table('stock_movements')->insert([
            'variant_id' => $variant->id, 'location_id' => $warehouse->id, 'batch_id' => $movement->batch_id,
            'signed_qty' => -1, 'signed_value' => '-10.0000', 'unit_cost' => '10.0000', 'movement_type' => 'sale_dispatch',
            'source_type' => 'test_sale', 'source_id' => 1, 'operation_key' => 'test_sale:1', 'business_date' => '2026-12-02',
            'created_at' => now(),
        ]);

        try {
            app(ReverseOwnedReceipt::class)->handle('test_document', 1, '2026-12-02', 'إلغاء');
            $this->fail('Reversal after an outflow was accepted.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('STOCK_CONSUMED_AFTER_RECEIPT', $e->errorCode());
        }

        $this->assertSame(10, CostPool::query()->sole()->active_qty);
    }

    public function test_receipt_dated_before_a_later_outflow_is_refused(): void
    {
        $warehouse = $this->warehouse();
        $variant = $this->variant();
        $movement = $this->receive($warehouse, 1, [new StockReceiptLine($variant->id, 10, '100.00')], '2026-11-20')[0];

        DB::table('stock_movements')->insert([
            'variant_id' => $variant->id, 'location_id' => $warehouse->id, 'batch_id' => $movement->batch_id,
            'signed_qty' => -1, 'signed_value' => '-10.0000', 'unit_cost' => '10.0000', 'movement_type' => 'sale_dispatch',
            'source_type' => 'test_sale', 'source_id' => 1, 'operation_key' => 'test_sale:1', 'business_date' => '2026-11-25',
            'created_at' => now(),
        ]);

        $this->expectExceptionObject(new BusinessRuleException(__('inventory::stock.errors.backdated_receipt'), 'STOCK_BACKDATED_RECEIPT'));

        $this->receive($warehouse, 2, [new StockReceiptLine($variant->id, 5, '50.00')], '2026-11-24');
    }

    public function test_reversal_is_refused_when_the_units_are_reserved(): void
    {
        $warehouse = $this->warehouse();
        $variant = $this->variant();
        $this->receive($warehouse, 1, [new StockReceiptLine($variant->id, 10, '100.00')]);
        StockBalance::query()->update(['reserved' => 1]);

        $this->expectExceptionObject(new BusinessRuleException(__('inventory::stock.errors.insufficient_for_reversal'), 'STOCK_INSUFFICIENT_FOR_REVERSAL'));

        app(ReverseOwnedReceipt::class)->handle('test_document', 1, '2026-12-02', 'إلغاء');
    }

    public function test_stock_movements_are_immutable(): void
    {
        $movement = $this->receive($this->warehouse(), 1, [new StockReceiptLine($this->variant()->id, 1, '10')])[0];

        $this->expectException(LogicException::class);

        $movement->signed_qty = 2;
        $movement->save();
    }

    public function test_supplier_offered_quantity_is_not_owned_stock(): void
    {
        // T02: supplier availability 100, KOI owns 0.
        $this->actingAs(User::factory()->owner()->create());
        app(SaveSupplierOffer::class)->handle(Supplier::factory()->create(), null, $this->variant()->id, null, 100, true, '80');

        $this->assertSame(0, CostPool::query()->count());
        $this->assertSame(0, StockBalance::query()->count());
    }

    /**
     * @param  list<StockReceiptLine>  $lines
     * @return list<StockMovement>
     */
    private function receive(StockLocation $location, int $sourceId, array $lines, string $date = '2026-12-01'): array
    {
        return app(ReceiveOwnedStock::class)->handle(new StockReceipt($location->id, 'test_document', $sourceId, 'DOC-'.$sourceId, $date, $lines));
    }
}
