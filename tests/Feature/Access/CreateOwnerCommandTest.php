<?php

namespace Tests\Feature\Access;

use App\Modules\Access\Enums\UserRole;
use App\Modules\Access\Models\User;
use App\Shared\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateOwnerCommandTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'koi-Owner-Pass-2026';

    public function test_it_creates_an_active_owner_and_audits_it(): void
    {
        $this->artisan('koi:create-owner')
            ->expectsQuestion('الاسم', 'مالك كوي')
            ->expectsQuestion('البريد الإلكتروني', 'Owner@Koi.test')
            ->expectsQuestion('كلمة المرور', self::PASSWORD)
            ->expectsQuestion('تأكيد كلمة المرور', self::PASSWORD)
            ->assertSuccessful();

        $owner = User::where('email', 'owner@koi.test')->sole();
        $this->assertSame(UserRole::Owner, $owner->role);
        $this->assertTrue($owner->isActive());

        $audit = AuditLog::where('action', 'user.created')->sole();
        $this->assertNull($audit->actor_id);
        $this->assertSame('koi:create-owner', $audit->reason);
    }

    public function test_it_rejects_a_duplicate_email(): void
    {
        User::factory()->create(['email' => 'owner@koi.test']);

        $this->artisan('koi:create-owner')
            ->expectsQuestion('الاسم', 'مالك')
            ->expectsQuestion('البريد الإلكتروني', 'owner@koi.test')
            ->expectsQuestion('كلمة المرور', self::PASSWORD)
            ->expectsQuestion('تأكيد كلمة المرور', self::PASSWORD)
            ->assertFailed();

        $this->assertSame(1, User::count());
    }

    public function test_it_rejects_mismatched_password_confirmation(): void
    {
        $this->artisan('koi:create-owner')
            ->expectsQuestion('الاسم', 'مالك')
            ->expectsQuestion('البريد الإلكتروني', 'owner@koi.test')
            ->expectsQuestion('كلمة المرور', self::PASSWORD)
            ->expectsQuestion('تأكيد كلمة المرور', 'different-password-1')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
