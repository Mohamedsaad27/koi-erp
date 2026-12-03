<?php

namespace Tests\Feature\Shipping;

use App\Modules\Access\Models\User;
use App\Modules\Shipping\Models\Courier;
use App\Modules\Shipping\Queries\CourierOptions;
use App\Shared\Audit\AuditLog;
use App\Shared\Enums\RecordStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class CourierTest extends TestCase
{
    use RefreshDatabase;

    public function test_operations_staff_add_edit_and_archive_a_courier(): void
    {
        $this->actingAs(User::factory()->operations()->create());

        $this->post(route('shipping.couriers.store'), ['name' => ' بوسطة ', 'phone' => '+20 100 123 4567', 'notes' => ''])
            ->assertSessionHas('status', __('shipping::couriers.messages.created'));

        $courier = Courier::query()->sole();
        $this->assertSame(['بوسطة', '01001234567', null], [$courier->name, $courier->normalized_phone, $courier->notes]);
        $this->assertTrue(AuditLog::query()->where('action', 'courier.created')->exists());

        $this->put(route('shipping.couriers.update', $courier), ['name' => 'بوسطة إكسبريس', 'phone' => '', 'notes' => 'تحصيل أسبوعي'])
            ->assertRedirect(route('shipping.couriers.edit', $courier));
        $this->assertSame(['بوسطة إكسبريس', null], [$courier->fresh()->name, $courier->fresh()->normalized_phone]);

        $this->assertSame([$courier->id => 'بوسطة إكسبريس'], app(CourierOptions::class)->selectable());

        $this->post(route('shipping.couriers.archive', $courier), ['reason' => 'توقف التعامل']);
        $this->assertSame(RecordStatus::Archived, $courier->fresh()->status);
        $this->assertSame([], app(CourierOptions::class)->selectable());
        $this->assertFalse(app(CourierOptions::class)->isSelectable($courier->id));

        $this->get(route('shipping.couriers.index'))->assertOk()->assertSee('بوسطة إكسبريس');
    }

    public function test_name_is_unique_and_phone_must_be_valid(): void
    {
        Courier::factory()->create(['name' => 'جي آند تي']);

        $this->actingAs(User::factory()->operations()->create())
            ->post(route('shipping.couriers.store'), ['name' => 'جي آند تي', 'phone' => '123'])
            ->assertSessionHasErrors([
                'name' => __('shipping::couriers.errors.duplicate_name'),
                'phone' => __('shipping::couriers.errors.invalid_phone'),
            ]);

        $this->assertSame(1, Courier::query()->count());
    }

    public function test_guests_are_sent_to_login_and_couriers_are_never_deleted(): void
    {
        $this->get(route('shipping.couriers.index'))->assertRedirect(route('access.login'));

        $this->expectException(LogicException::class);

        Courier::factory()->create()->delete();
    }
}
