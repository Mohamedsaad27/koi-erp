<?php

namespace Tests\Feature\Access;

use App\Modules\Access\Actions\DeactivateUser;
use App\Modules\Access\Enums\UserRole;
use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use App\Shared\Audit\AuditLog;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private const STRONG_PASSWORD = 'koi-Strong-Pass-2026';

    /**
     * @return array<string, array{string, string}>
     */
    public static function ownerOnlyEndpoints(): array
    {
        return [
            'index' => ['get', 'access.users.index'],
            'create form' => ['get', 'access.users.create'],
            'store' => ['post', 'access.users.store'],
            'edit form' => ['get', 'access.users.edit'],
            'update' => ['put', 'access.users.update'],
            'deactivate' => ['post', 'access.users.deactivate'],
            'activate' => ['post', 'access.users.activate'],
            'reset password' => ['put', 'access.users.password'],
        ];
    }

    #[DataProvider('ownerOnlyEndpoints')]
    public function test_operations_staff_are_denied_every_user_management_endpoint(string $method, string $route): void
    {
        $operations = User::factory()->operations()->create();
        $target = User::factory()->create();
        $url = str_contains($route, 'index') || str_contains($route, 'create') || str_contains($route, 'store')
            ? route($route)
            : route($route, $target);

        $this->actingAs($operations)
            ->{$method}($url, ['name' => 'x', 'email' => 'x@example.com', 'role' => 'owner', 'reason' => 'x'])
            ->assertForbidden();

        $this->assertSame(UserRole::Operations, $target->fresh()->role);
        $this->assertTrue($target->fresh()->isActive());
    }

    public function test_owner_sees_users_navigation_and_operations_does_not(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/')->assertSee('المستخدمون');
        $this->actingAs(User::factory()->operations()->create())->get('/')->assertDontSee('المستخدمون');
    }

    public function test_owner_can_list_users(): void
    {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->create(['name' => 'موظف العمليات']);

        $this->actingAs($owner)
            ->get(route('access.users.index'))
            ->assertOk()
            ->assertSee('موظف العمليات')
            ->assertSee('العمليات')
            ->assertSee('نشط');
    }

    public function test_owner_can_create_a_user_and_creation_is_audited_without_password(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->post(route('access.users.store'), [
                'name' => 'سارة',
                'email' => 'Sara@Example.com',
                'role' => 'operations',
                'password' => self::STRONG_PASSWORD,
                'password_confirmation' => self::STRONG_PASSWORD,
            ])
            ->assertRedirect(route('access.users.index'))
            ->assertSessionHas('status', 'تمت إضافة المستخدم.');

        $user = User::where('email', 'sara@example.com')->firstOrFail();
        $this->assertSame(UserRole::Operations, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertTrue(Hash::check(self::STRONG_PASSWORD, $user->password));

        $audit = AuditLog::where('action', 'user.created')->sole();
        $this->assertSame($owner->id, $audit->actor_id);
        $this->assertSame($user->id, $audit->target_id);
        $this->assertArrayNotHasKey('password', $audit->safe_after);
        $this->assertStringNotContainsString(self::STRONG_PASSWORD, json_encode($audit->getAttributes()));
    }

    public function test_short_password_is_rejected(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('access.users.store'), [
                'name' => 'x', 'email' => 'x@example.com', 'role' => 'operations',
                'password' => 'short-1', 'password_confirmation' => 'short-1',
            ])
            ->assertSessionHasErrors(['password' => 'يجب أن يكون طول كلمة المرور 10 حرفًا على الأقل.']);

        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_leaked_password_is_rejected(): void
    {
        $this->fakeLeakedPassword(self::STRONG_PASSWORD);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('access.users.store'), [
                'name' => 'x', 'email' => 'x@example.com', 'role' => 'operations',
                'password' => self::STRONG_PASSWORD, 'password_confirmation' => self::STRONG_PASSWORD,
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->post(route('access.users.store'), [
                'name' => 'x', 'email' => strtoupper($owner->email), 'role' => 'operations',
                'password' => self::STRONG_PASSWORD, 'password_confirmation' => self::STRONG_PASSWORD,
            ])
            ->assertSessionHasErrors(['email' => 'البريد الإلكتروني مستخدم من قبل.']);
    }

    public function test_owner_can_update_a_user_and_change_is_audited(): void
    {
        $owner = User::factory()->owner()->create();
        $user = User::factory()->create();

        $this->actingAs($owner)
            ->put(route('access.users.update', $user), ['name' => 'اسم جديد', 'email' => $user->email, 'role' => 'owner'])
            ->assertRedirect(route('access.users.edit', $user));

        $this->assertSame(UserRole::Owner, $user->fresh()->role);
        $audit = AuditLog::where('action', 'user.updated')->sole();
        $this->assertSame('operations', $audit->safe_before['role']);
        $this->assertSame('owner', $audit->safe_after['role']);
    }

    public function test_the_last_active_owner_cannot_be_demoted(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->from(route('access.users.edit', $owner))
            ->put(route('access.users.update', $owner), ['name' => $owner->name, 'email' => $owner->email, 'role' => 'operations'])
            ->assertRedirect(route('access.users.edit', $owner))
            ->assertSessionHas('error', __('access::users.errors.last_owner'));

        $this->assertTrue($owner->fresh()->isOwner());
        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.updated']);
    }

    public function test_owner_can_be_demoted_when_another_active_owner_exists(): void
    {
        $owner = User::factory()->owner()->create();
        $otherOwner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->put(route('access.users.update', $otherOwner), ['name' => $otherOwner->name, 'email' => $otherOwner->email, 'role' => 'operations'])
            ->assertSessionHasNoErrors();

        $this->assertFalse($otherOwner->fresh()->isOwner());
    }

    public function test_owner_can_deactivate_a_user_with_a_reason_and_sessions_are_revoked(): void
    {
        config(['session.driver' => 'database']);
        $owner = User::factory()->owner()->create();
        $user = User::factory()->create();
        DB::table('sessions')->insert([
            'id' => 'staff-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time(),
        ]);

        $this->actingAs($owner)
            ->post(route('access.users.deactivate', $user), ['reason' => 'انتهاء التعاقد'])
            ->assertRedirect(route('access.users.edit', $user));

        $user->refresh();
        $this->assertSame(UserStatus::Inactive, $user->status);
        $this->assertNotNull($user->deactivated_at);
        $this->assertDatabaseMissing('sessions', ['id' => 'staff-session']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.deactivated', 'target_id' => $user->id, 'reason' => 'انتهاء التعاقد']);
    }

    public function test_deactivation_requires_a_reason(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('access.users.deactivate', $user), ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'حقل السبب مطلوب.']);

        $this->assertTrue($user->fresh()->isActive());
    }

    public function test_owner_cannot_deactivate_themself(): void
    {
        $owner = User::factory()->owner()->create();
        User::factory()->owner()->create();

        $this->actingAs($owner)
            ->post(route('access.users.deactivate', $owner), ['reason' => 'اختبار'])
            ->assertSessionHas('error', __('access::users.errors.self_deactivation'));

        $this->assertTrue($owner->fresh()->isActive());
    }

    public function test_the_last_active_owner_cannot_be_deactivated(): void
    {
        $actor = User::factory()->operations()->create();
        $soleOwner = User::factory()->owner()->create();

        $this->expectException(BusinessRuleException::class);

        try {
            app(DeactivateUser::class)->handle($actor, $soleOwner, 'اختبار');
        } finally {
            $this->assertTrue($soleOwner->fresh()->isActive());
        }
    }

    public function test_owner_can_reactivate_a_user(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('access.users.activate', $user))
            ->assertSessionHas('status', 'تم تفعيل الحساب.');

        $this->assertTrue($user->fresh()->isActive());
        $this->assertNull($user->fresh()->deactivated_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.activated', 'target_id' => $user->id]);
    }

    public function test_owner_can_reset_a_password_and_the_new_password_works(): void
    {
        $owner = User::factory()->owner()->create();
        $user = User::factory()->create();

        $this->actingAs($owner)
            ->put(route('access.users.password', $user), [
                'password' => self::STRONG_PASSWORD,
                'password_confirmation' => self::STRONG_PASSWORD,
            ])
            ->assertSessionHas('status', 'تمت إعادة تعيين كلمة المرور.');

        $this->assertTrue(Hash::check(self::STRONG_PASSWORD, $user->fresh()->password));
        $audit = AuditLog::where('action', 'user.password_reset')->sole();
        $this->assertNull($audit->safe_after);
        $this->assertStringNotContainsString(self::STRONG_PASSWORD, json_encode($audit->getAttributes()));
    }

    public function test_user_list_can_be_searched_by_name_or_email(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'منى المالكة']);
        User::factory()->create(['name' => 'سارة', 'email' => 'sara@koi.test']);
        User::factory()->create(['name' => 'أحمد', 'email' => 'ahmed@koi.test']);

        $this->actingAs($owner)
            ->get(route('access.users.index', ['q' => 'sara@']))
            ->assertOk()
            ->assertSee('sara@koi.test')
            ->assertDontSee('ahmed@koi.test');

        $this->actingAs($owner)
            ->get(route('access.users.index', ['q' => 'أحمد']))
            ->assertSee('ahmed@koi.test')
            ->assertDontSee('sara@koi.test');
    }

    public function test_user_list_can_be_filtered_by_status_and_ignores_unknown_values(): void
    {
        // The owner's own email is always in the header, so assert on another active user.
        $owner = User::factory()->owner()->create();
        User::factory()->create(['email' => 'active@koi.test']);
        User::factory()->inactive()->create(['email' => 'left@koi.test']);

        $this->actingAs($owner)
            ->get(route('access.users.index', ['status' => 'inactive']))
            ->assertSee('left@koi.test')
            ->assertDontSee('active@koi.test');

        $this->actingAs($owner)
            ->get(route('access.users.index', ['status' => 'not-a-status']))
            ->assertOk()
            ->assertSee('left@koi.test')
            ->assertSee('active@koi.test');
    }

    public function test_filtered_empty_list_offers_a_reset(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('access.users.index', ['q' => 'no-such-user']))
            ->assertOk()
            ->assertSee('لا توجد نتائج مطابقة لبحثك.')
            ->assertSee('إعادة تعيين');
    }

    public function test_passwords_are_never_repopulated_after_validation_errors(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->from(route('access.users.create'))
            ->followingRedirects()
            ->post(route('access.users.store'), [
                'name' => 'x', 'email' => 'not-an-email', 'role' => 'operations',
                'password' => self::STRONG_PASSWORD, 'password_confirmation' => self::STRONG_PASSWORD,
            ])
            ->assertOk()
            ->assertSee('value="not-an-email"', false)
            ->assertDontSee(self::STRONG_PASSWORD)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('إظهار كلمة المرور');
    }
}
