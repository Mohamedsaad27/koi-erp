<?php

namespace Tests\Feature;

use App\Modules\Access\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Master data (Phase 2 decision 8) is open to operations staff and closed to guests.
 */
class MasterDataAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function listPages(): array
    {
        return [
            'products' => ['catalog.products.index', 'المنتجات'],
            'brands' => ['catalog.brands.index', 'الماركات'],
            'categories' => ['catalog.categories.index', 'التصنيفات'],
            'suppliers' => ['suppliers.index', 'الموردون'],
            'customers' => ['customers.index', 'العملاء'],
            'locations' => ['inventory.locations.index', 'مواقع المخزون'],
        ];
    }

    #[DataProvider('listPages')]
    public function test_operations_staff_open_master_data_lists(string $route, string $title): void
    {
        $this->actingAs(User::factory()->operations()->create())
            ->get(route($route))
            ->assertOk()
            ->assertSeeText($title);
    }

    #[DataProvider('listPages')]
    public function test_guests_are_redirected_to_login(string $route): void
    {
        $this->get(route($route))->assertRedirect(route('access.login'));
    }

    public function test_master_data_has_no_delete_routes(): void
    {
        $deleteRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('DELETE', $route->methods(), true))
            ->map(fn ($route) => $route->uri())
            ->filter(fn (string $uri) => preg_match('#^(catalog|suppliers|customers|inventory|finance)/#', $uri) === 1)
            ->values()
            ->all();

        $this->assertSame([], $deleteRoutes);
    }

    public function test_master_data_navigation_is_shown_to_operations_staff(): void
    {
        $this->actingAs(User::factory()->operations()->create())
            ->get('/')
            ->assertSeeText('الكتالوج والمخزون')
            ->assertSeeText('الموردون والعملاء')
            ->assertDontSeeText('القيود اليومية');
    }
}
