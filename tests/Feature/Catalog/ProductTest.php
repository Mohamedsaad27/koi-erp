<?php

namespace Tests\Feature\Catalog;

use App\Modules\Access\Models\User;
use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\DTOs\VariantData;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Queries\FindVariant;
use App\Shared\Audit\AuditLog;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_operations_staff_create_a_product_with_a_generated_sku(): void
    {
        $brand = Brand::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs(User::factory()->operations()->create())
            ->post(route('catalog.products.store'), $this->productPayload($brand, $category, [
                'sku' => 'MY-OWN-SKU',
                'retail_price' => '٢٥٠.٥',
            ]));

        $product = Product::query()->with('variants')->sole();
        $variant = $product->variants->sole();

        $response->assertRedirect(route('catalog.products.edit', $product))
            ->assertSessionHas('status', 'تمت إضافة المنتج برمز الصنف KOI-000001.');
        $this->assertSame('KOI-000001', $variant->sku);
        $this->assertSame('250.50', $variant->retail_price);
        $this->assertSame('180.00', $variant->wholesale_price);
        $this->assertNull($variant->variant_name);
        $this->assertSame(1, AuditLog::query()->where('action', 'product.created')->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'variant.created')->count());
    }

    public function test_skus_are_sequential_across_products_and_variants(): void
    {
        $first = $this->createProduct();
        $this->createProduct();

        $this->actingAs(User::factory()->create())
            ->post(route('catalog.variants.store', $first), ['variant_name' => '100 مل', 'retail_price' => '300', 'wholesale_price' => '220']);

        $this->assertSame(['KOI-000001', 'KOI-000002', 'KOI-000003'], ProductVariant::query()->orderBy('id')->pluck('sku')->all());
    }

    public function test_database_rejects_a_duplicate_sku(): void
    {
        // T01
        $variant = $this->createProduct()->variants->sole();
        $other = $this->createProduct();

        $this->expectException(UniqueConstraintViolationException::class);

        $duplicate = new ProductVariant(['retail_price' => '1.00', 'wholesale_price' => '1.00']);
        $duplicate->product_id = $other->id;
        $duplicate->sku = $variant->sku;
        $duplicate->status = RecordStatus::Active;
        $duplicate->save();
    }

    public function test_sku_never_changes_after_creation(): void
    {
        $variant = $this->createProduct()->variants->sole();

        $this->expectException(LogicException::class);

        $variant->forceFill(['sku' => 'KOI-999999'])->save();
    }

    public function test_duplicate_barcode_is_rejected(): void
    {
        $this->createProduct(barcode: '6221234567890');
        $brand = Brand::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('catalog.products.store'), $this->productPayload($brand, $category, ['barcode' => '6221234567890']))
            ->assertSessionHasErrors(['barcode' => 'الباركود مستخدم من قبل.']);

        $this->assertSame(1, Product::query()->count());
    }

    #[TestWith(['100.555'])]
    #[TestWith(['-5'])]
    #[TestWith(['1e3'])]
    #[TestWith(['abc'])]
    public function test_invalid_prices_are_rejected(string $price): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('catalog.products.store'), $this->productPayload(Brand::factory()->create(), Category::factory()->create(), ['retail_price' => $price]))
            ->assertSessionHasErrors(['retail_price' => 'يجب أن يكون سعر القطاعي رقمًا موجبًا بحد أقصى خانتين عشريتين.']);

        $this->assertSame(0, Product::query()->count());
    }

    public function test_store_requires_product_and_price_fields(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('catalog.products.store'), [])
            ->assertSessionHasErrors([
                'name' => 'حقل اسم المنتج مطلوب.',
                'brand_id' => 'حقل الماركة مطلوب.',
                'category_id' => 'حقل التصنيف مطلوب.',
                'retail_price' => 'حقل سعر القطاعي مطلوب.',
                'wholesale_price' => 'حقل سعر الجملة مطلوب.',
            ]);
    }

    public function test_archived_brand_cannot_be_used_for_a_new_product(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('catalog.products.store'), $this->productPayload(Brand::factory()->archived()->create(), Category::factory()->create()))
            ->assertSessionHasErrors(['brand_id' => 'القيمة المختارة في الماركة غير صالحة.']);
    }

    public function test_product_keeps_its_archived_brand_when_edited(): void
    {
        $product = $this->createProduct();
        $product->brand->forceFill(['status' => RecordStatus::Archived])->save();

        $this->actingAs(User::factory()->create())
            ->put(route('catalog.products.update', $product), [
                'name' => 'سيروم فيتامين سي',
                'brand_id' => $product->brand_id,
                'category_id' => $product->category_id,
            ])
            ->assertRedirect(route('catalog.products.edit', $product));

        $this->assertSame('سيروم فيتامين سي', $product->fresh()->name);
    }

    public function test_variant_update_changes_prices_but_not_the_sku(): void
    {
        $variant = $this->createProduct()->variants->sole();

        $this->actingAs(User::factory()->create())
            ->put(route('catalog.variants.update', $variant), [
                'sku' => 'HACKED',
                'variant_name' => '30 مل',
                'retail_price' => '275',
                'wholesale_price' => '200.5',
            ])
            ->assertRedirect(route('catalog.variants.edit', $variant));

        $variant->refresh();
        $this->assertSame('KOI-000001', $variant->sku);
        $this->assertSame('275.00', $variant->retail_price);
        $this->assertSame('200.50', $variant->wholesale_price);
        $this->assertSame('30 مل', $variant->variant_name);
    }

    public function test_archived_variants_and_products_are_not_selectable(): void
    {
        $archivedVariant = $this->createProduct()->variants->sole();
        $archivedProduct = $this->createProduct();
        $activeVariant = $this->createProduct()->variants->sole();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('catalog.variants.archive', $archivedVariant), ['reason' => 'توقف الإنتاج']);
        $this->actingAs($user)->post(route('catalog.products.archive', $archivedProduct));

        $findVariant = app(FindVariant::class);
        $this->assertNull($findVariant->bySku($archivedVariant->sku));
        $this->assertNull($findVariant->bySku($archivedProduct->variants->sole()->sku));
        $this->assertSame($activeVariant->id, $findVariant->bySku(strtolower($activeVariant->sku))['id']);
        $this->assertSame('توقف الإنتاج', AuditLog::query()->where('action', 'variant.archived')->sole()->reason);
    }

    public function test_product_list_finds_a_product_by_sku(): void
    {
        $this->createProduct(name: 'كريم مرطب');
        $this->createProduct(name: 'غسول وجه');

        $this->actingAs(User::factory()->create())
            ->get(route('catalog.products.index', ['q' => 'KOI-000002']))
            ->assertOk()
            ->assertSeeText('غسول وجه')
            ->assertDontSeeText('كريم مرطب')
            ->assertSeeText('120.00 ج.م');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('catalog.products.index'))->assertRedirect(route('access.login'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function productPayload(Brand $brand, Category $category, array $overrides = []): array
    {
        return array_merge([
            'name' => 'سيروم فيتامين سي',
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'retail_price' => '250',
            'wholesale_price' => '180',
        ], $overrides);
    }

    private function createProduct(string $name = 'منتج', ?string $barcode = null): Product
    {
        return app(CreateProduct::class)->handle(
            Brand::factory()->create()->id,
            Category::factory()->create()->id,
            $name,
            null,
            new VariantData(null, $barcode, '150.00', '120.00', 0),
        );
    }
}
