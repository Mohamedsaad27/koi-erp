<?php

namespace Tests\Feature\Customers;

use App\Modules\Access\Models\User;
use App\Modules\Customers\Enums\CustomerType;
use App\Modules\Customers\Models\Customer;
use App\Shared\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_operations_staff_create_a_pharmacy_with_a_normalized_phone(): void
    {
        $this->actingAs(User::factory()->operations()->create())
            ->post(route('customers.store'), ['type' => 'pharmacy', 'name' => 'صيدلية النور', 'phone' => '+20 100-123 4567'])
            ->assertRedirect(route('customers.edit', Customer::query()->sole()));

        $customer = Customer::query()->sole();
        $this->assertSame(CustomerType::Pharmacy, $customer->type);
        $this->assertSame('01001234567', $customer->normalized_phone);

        $log = AuditLog::query()->where('action', 'customer.created')->sole();
        $this->assertTrue($log->safe_after['has_phone']);
        $this->assertStringNotContainsString('01001234567', json_encode($log->safe_after));
    }

    public function test_the_same_phone_in_another_format_is_rejected(): void
    {
        Customer::factory()->withPhone('01001234567')->create();

        $this->actingAs(User::factory()->create())
            ->post(route('customers.store'), ['type' => 'individual', 'name' => 'أحمد', 'phone' => '00201001234567'])
            ->assertSessionHasErrors(['phone' => 'رقم الهاتف مسجّل لعميل آخر.']);

        $this->assertSame(1, Customer::query()->count());
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('customers.store'), ['type' => 'individual', 'name' => 'أحمد', 'phone' => '0223456789'])
            ->assertSessionHasErrors(['phone' => 'رقم الهاتف غير صالح. أدخل رقم موبايل مصري من 11 رقمًا يبدأ بـ 010 أو 011 أو 012 أو 015.']);
    }

    public function test_several_customers_may_have_no_phone(): void
    {
        $user = User::factory()->create();

        foreach (['صيدلية أ', 'صيدلية ب'] as $name) {
            $this->actingAs($user)->post(route('customers.store'), ['type' => 'pharmacy', 'name' => $name]);
        }

        $this->assertSame(2, Customer::query()->whereNull('normalized_phone')->count());
    }

    public function test_customer_keeps_its_own_phone_on_update(): void
    {
        $customer = Customer::factory()->withPhone('01112223334')->create();

        $this->actingAs(User::factory()->create())
            ->put(route('customers.update', $customer), ['type' => 'pharmacy', 'name' => 'اسم جديد', 'phone' => '01112223334'])
            ->assertRedirect(route('customers.edit', $customer));

        $this->assertSame('اسم جديد', $customer->fresh()->name);
    }

    public function test_search_by_phone_matches_any_format(): void
    {
        Customer::factory()->withPhone('01001234567')->create(['name' => 'صيدلية الشفاء']);
        Customer::factory()->create(['name' => 'صيدلية أخرى']);

        $this->actingAs(User::factory()->create())
            ->get(route('customers.index', ['q' => '+201001234567']))
            ->assertOk()
            ->assertSeeText('صيدلية الشفاء')
            ->assertDontSeeText('صيدلية أخرى');
    }
}
