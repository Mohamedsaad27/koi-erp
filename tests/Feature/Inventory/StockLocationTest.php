<?php

namespace Tests\Feature\Inventory;

use App\Modules\Access\Models\User;
use App\Modules\Inventory\Database\Seeders\SystemLocationsSeeder;
use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Suppliers\Models\Supplier;
use App\Shared\Enums\RecordStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_transit_and_returns_once(): void
    {
        $this->seed(SystemLocationsSeeder::class);
        $this->seed(SystemLocationsSeeder::class);

        $this->assertSame(
            [LocationType::Transit, LocationType::Returns],
            StockLocation::query()->where('is_system', true)->orderBy('id')->pluck('type')->all(),
        );
    }

    public function test_system_locations_cannot_be_archived(): void
    {
        $this->seed(SystemLocationsSeeder::class);
        $transit = StockLocation::query()->where('type', LocationType::Transit->value)->sole();

        $this->actingAs(User::factory()->owner()->create())
            ->from(route('inventory.locations.edit', $transit))
            ->post(route('inventory.locations.archive', $transit))
            ->assertSessionHas('error', 'مواقع النظام لا تُؤرشف.');

        $this->assertSame(RecordStatus::Active, $transit->fresh()->status);
    }

    public function test_supplier_location_requires_an_active_supplier(): void
    {
        $user = User::factory()->operations()->create();
        $archived = Supplier::factory()->archived()->create();

        $this->actingAs($user)
            ->post(route('inventory.locations.store'), ['name' => 'مخزن المورد', 'type' => 'supplier'])
            ->assertSessionHasErrors(['supplier_id' => 'اختر موردًا نشطًا للموقع الموجود لدى مورد.']);

        $this->actingAs($user)
            ->from(route('inventory.locations.create'))
            ->post(route('inventory.locations.store'), ['name' => 'مخزن المورد', 'type' => 'supplier', 'supplier_id' => $archived->id])
            ->assertSessionHas('error', 'اختر موردًا نشطًا للموقع الموجود لدى مورد.');

        $this->assertSame(0, StockLocation::query()->count());
    }

    public function test_supplier_location_is_created_for_an_active_supplier(): void
    {
        $supplier = Supplier::factory()->create();

        $this->actingAs(User::factory()->operations()->create())
            ->post(route('inventory.locations.store'), ['name' => 'مخزن المورد', 'type' => 'supplier', 'supplier_id' => $supplier->id])
            ->assertRedirect(route('inventory.locations.index'));

        $location = StockLocation::query()->sole();
        $this->assertSame(LocationType::Supplier, $location->type);
        $this->assertSame($supplier->id, $location->supplier_id);
    }

    public function test_transit_type_cannot_be_created_manually(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('inventory.locations.store'), ['name' => 'طريق ثاني', 'type' => 'transit'])
            ->assertSessionHasErrors('type');

        $this->assertSame(0, StockLocation::query()->count());
    }

    public function test_internal_location_cannot_link_a_supplier(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('inventory.locations.store'), ['name' => 'المكتب', 'type' => 'internal', 'supplier_id' => Supplier::factory()->create()->id])
            ->assertSessionHasErrors(['supplier_id' => 'المورد يُحدَّد فقط للمواقع الموجودة لدى مورد.']);
    }

    public function test_update_changes_only_the_name(): void
    {
        $this->seed(SystemLocationsSeeder::class);
        $transit = StockLocation::query()->where('type', LocationType::Transit->value)->sole();

        $this->actingAs(User::factory()->create())
            ->put(route('inventory.locations.update', $transit), ['name' => 'شحنات خارجة', 'type' => 'internal'])
            ->assertRedirect(route('inventory.locations.edit', $transit));

        $this->assertSame('شحنات خارجة', $transit->fresh()->name);
        $this->assertSame(LocationType::Transit, $transit->fresh()->type);
    }
}
