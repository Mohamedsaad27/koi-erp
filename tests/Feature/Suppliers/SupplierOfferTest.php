<?php

namespace Tests\Feature\Suppliers;

use App\Modules\Access\Models\User;
use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\DTOs\VariantData;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Suppliers\Actions\SaveSupplierOffer;
use App\Modules\Suppliers\Models\Supplier;
use App\Modules\Suppliers\Models\SupplierPriceHistory;
use App\Modules\Suppliers\Models\SupplierProduct;
use App\Shared\Audit\AuditLog;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierOfferTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_records_an_offer_with_cost_and_price_history(): void
    {
        $supplier = Supplier::factory()->create();
        $variant = $this->createVariant();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('suppliers.offers.store', $supplier), [
                'sku' => strtolower($variant->sku),
                'supplier_sku' => 'SUP-77',
                'indicative_qty' => '100',
                'quoted_cost' => '80.12345',
            ])
            ->assertSessionHasErrors(['quoted_cost' => 'يجب أن يكون سعر التكلفة المعروض رقمًا موجبًا بحد أقصى أربع خانات عشرية.']);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('suppliers.offers.store', $supplier), [
                'sku' => strtolower($variant->sku),
                'supplier_sku' => 'SUP-77',
                'indicative_qty' => '100',
                'quoted_cost' => '80.5',
                'confirm_now' => '1',
            ])
            ->assertRedirect(route('suppliers.edit', $supplier));

        $offer = SupplierProduct::query()->sole();
        $this->assertSame($variant->id, $offer->variant_id);
        $this->assertSame('80.5000', $offer->quoted_cost);
        $this->assertSame(100, $offer->indicative_qty);
        $this->assertNotNull($offer->confirmed_at);
        $this->assertSame(['80.5000'], SupplierPriceHistory::query()->pluck('cost')->all());
    }

    public function test_offered_quantity_is_never_owned_stock(): void
    {
        // T02 (Phase 2 part): supplier availability 100 is recorded only as an
        // indicative offer. The full T02 (owned valuation zero) lands with the
        // Phase 3 inventory tables.
        $this->offer(indicativeQty: 100);

        $offer = SupplierProduct::query()->sole();
        $this->assertSame(100, $offer->indicative_qty);
        $this->assertNull($offer->confirmed_at);
    }

    public function test_cost_change_writes_one_history_row_and_same_cost_writes_none(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $offer = $this->offer(cost: '80');
        $save = app(SaveSupplierOffer::class);

        $save->handle($offer->supplier, $offer, null, null, 100, false, '80.0000');
        $save->handle($offer->supplier, $offer, null, null, 100, false, '95.25');

        $this->assertSame(['80.0000', '95.2500'], SupplierPriceHistory::query()->orderBy('id')->pluck('cost')->all());
        $this->assertSame('95.2500', $offer->fresh()->quoted_cost);
    }

    public function test_operations_staff_cannot_set_or_see_costs(): void
    {
        $offer = $this->offer(cost: '80', actor: User::factory()->owner()->create());
        $operations = User::factory()->operations()->create();

        $this->actingAs($operations)
            ->put(route('suppliers.offers.update', $offer), ['indicative_qty' => '40', 'quoted_cost' => '1.00'])
            ->assertRedirect(route('suppliers.offers.edit', $offer));

        $this->assertSame('80.0000', $offer->fresh()->quoted_cost);
        $this->assertSame(40, $offer->fresh()->indicative_qty);
        $this->assertSame(1, SupplierPriceHistory::query()->count());

        $this->actingAs($operations)->get(route('suppliers.offers.edit', $offer))
            ->assertOk()
            ->assertDontSeeText('سعر التكلفة المعروض')
            ->assertDontSeeText('80.0000')
            ->assertSeeText('سعر التكلفة يظهر للمالك فقط.');

        $this->actingAs($operations)->get(route('suppliers.edit', $offer->supplier))
            ->assertOk()
            ->assertDontSeeText('80.00');
    }

    public function test_the_offer_action_refuses_a_cost_from_operations_staff(): void
    {
        $this->actingAs(User::factory()->operations()->create());

        $this->expectExceptionObject(new BusinessRuleException('تسجيل أسعار التكلفة متاح للمالك فقط.', 'SUPPLIER_COST_FORBIDDEN'));

        app(SaveSupplierOffer::class)->handle(Supplier::factory()->create(), null, $this->createVariant()->id, null, null, false, '10.00');
    }

    public function test_one_offer_per_supplier_and_variant(): void
    {
        $offer = $this->offer();

        $this->actingAs(User::factory()->create())
            ->post(route('suppliers.offers.store', $offer->supplier), ['sku' => ProductVariant::query()->findOrFail($offer->variant_id)->sku])
            ->assertSessionHasErrors(['sku' => 'يوجد عرض لهذا الصنف لدى نفس المورد. عدّل العرض الحالي بدلًا من إضافة عرض جديد.']);

        $this->assertSame(1, SupplierProduct::query()->count());
    }

    public function test_unknown_or_archived_sku_is_rejected(): void
    {
        $variant = $this->createVariant();
        $variant->forceFill(['status' => 'archived'])->save();
        $supplier = Supplier::factory()->create();
        $user = User::factory()->create();

        foreach (['KOI-999999', $variant->sku] as $sku) {
            $this->actingAs($user)
                ->post(route('suppliers.offers.store', $supplier), ['sku' => $sku])
                ->assertSessionHasErrors(['sku' => 'لا يوجد صنف نشط بهذا الرمز.']);
        }

        $this->assertSame(0, SupplierProduct::query()->count());
    }

    public function test_offer_changes_are_audited_without_the_cost(): void
    {
        $this->offer(cost: '80', actor: User::factory()->owner()->create());

        $log = AuditLog::query()->where('action', 'supplier_offer.created')->sole();
        $this->assertArrayNotHasKey('quoted_cost', $log->safe_after);
        $this->assertTrue($log->safe_after['cost_changed']);
    }

    private function offer(?int $indicativeQty = null, ?string $cost = null, ?User $actor = null): SupplierProduct
    {
        if ($actor) {
            $this->actingAs($actor);
        }

        return app(SaveSupplierOffer::class)->handle(
            Supplier::factory()->create(),
            null,
            $this->createVariant()->id,
            null,
            $indicativeQty,
            false,
            $cost,
        );
    }

    private function createVariant(): ProductVariant
    {
        return app(CreateProduct::class)->handle(
            Brand::factory()->create()->id,
            Category::factory()->create()->id,
            'كريم',
            null,
            new VariantData(null, null, '150.00', '120.00', 0),
        )->variants->sole();
    }
}
