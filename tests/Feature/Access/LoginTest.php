<?php

namespace Tests\Feature\Access;

use App\Modules\Access\Actions\AttemptLogin;
use App\Modules\Access\Models\User;
use App\Shared\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('access.login'));
    }

    public function test_login_page_is_arabic_and_right_to_left(): void
    {
        $this->get(route('access.login'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('تسجيل الدخول');
    }

    public function test_there_is_no_public_registration_route(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_active_user_can_log_in_and_session_is_regenerated(): void
    {
        $user = User::factory()->create();
        $sessionId = session()->getId();

        $this->post(route('access.login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'actor_id' => $user->id, 'target_id' => $user->id]);
    }

    public function test_wrong_password_is_rejected_with_arabic_message_and_audited(): void
    {
        $user = User::factory()->create();

        $this->from(route('access.login'))
            ->post(route('access.login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect(route('access.login'))
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
        $this->assertSame(1, AuditLog::where('action', 'auth.login_failed')->count());
    }

    public function test_inactive_user_cannot_log_in_and_gets_the_generic_message(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post(route('access.login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_login_is_locked_after_five_failed_attempts_even_with_correct_password(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < AttemptLogin::MAX_ATTEMPTS; $i++) {
            $this->post(route('access.login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $response = $this->post(route('access.login.store'), ['email' => $user->email, 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('محاولات دخول كثيرة', session('errors')->first('email'));
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.lockout']);
    }

    public function test_validation_messages_are_arabic(): void
    {
        $this->post(route('access.login.store'), [])
            ->assertSessionHasErrors([
                'email' => 'حقل البريد الإلكتروني مطلوب.',
                'password' => 'حقل كلمة المرور مطلوب.',
            ]);
    }

    public function test_authenticated_user_visiting_login_is_redirected_to_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('access.login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_user_can_log_out_and_logout_is_audited(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('access.logout'))
            ->assertRedirect(route('access.login'));

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.logout', 'actor_id' => $user->id]);
    }
}
