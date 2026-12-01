<?php

namespace Tests\Feature\Access;

use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeactivatedSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_deactivated_during_a_session_is_logged_out_on_the_next_request(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertOk();

        $user->forceFill(['status' => UserStatus::Inactive, 'deactivated_at' => now()])->save();

        $this->get('/')
            ->assertRedirect(route('access.login'))
            ->assertSessionHas('error', __('auth.deactivated'));

        $this->assertGuest();
    }
}
