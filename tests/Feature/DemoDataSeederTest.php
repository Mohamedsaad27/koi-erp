<?php

namespace Tests\Feature;

use App\Modules\Access\Models\User;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Customers\Models\Customer;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Suppliers\Models\SupplierPriceHistory;
use App\Modules\Suppliers\Models\SupplierProduct;
use App\Shared\Audit\AuditLog;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_is_created_through_the_module_actions(): void
    {
        $owner = User::factory()->owner()->create();

        $this->seed(DemoDataSeeder::class);

        $this->assertSame(12, Brand::query()->count());
        $this->assertSame(22, Category::query()->count());
        $this->assertSame(37, ProductVariant::query()->count());
        $this->assertSame('KOI-000037', ProductVariant::query()->orderByDesc('id')->value('sku'));
        $this->assertSame(22, SupplierProduct::query()->count());
        $this->assertSame(22, SupplierPriceHistory::query()->where('actor_id', $owner->id)->count());
        $this->assertSame(9, Customer::query()->count());
        $this->assertSame(3, StockLocation::query()->count());
        $this->assertSame(4, FinancialAccount::query()->count());
        $this->assertSame(0, JournalEntry::query()->count());
        $this->assertSame($owner->id, AuditLog::query()->where('action', 'product.created')->value('actor_id'));
    }

    public function test_running_it_twice_changes_nothing(): void
    {
        User::factory()->owner()->create();

        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(37, ProductVariant::query()->count());
        $this->assertSame(9, Customer::query()->count());
    }

    public function test_nothing_is_seeded_without_an_active_owner(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(0, Brand::query()->count());
    }

    public function test_reference_seeding_never_includes_demo_data(): void
    {
        User::factory()->owner()->create();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Brand::query()->count());
        $this->assertSame(30, ChartAccount::query()->count());
    }
}
