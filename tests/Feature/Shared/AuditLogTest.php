<?php

namespace Tests\Feature\Shared;

use App\Modules\Access\Models\User;
use App\Shared\Audit\AuditLog;
use App\Shared\Audit\RecordAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_fields_are_never_written(): void
    {
        $user = User::factory()->create();

        $log = app(RecordAudit::class)->handle(
            'test.action',
            $user,
            before: ['password' => 'old-secret', 'name' => 'قبل'],
            after: ['password' => 'new-secret', 'remember_token' => 'token', 'name' => 'بعد'],
            reason: 'سبب',
        );

        $this->assertSame(['name' => 'قبل'], $log->fresh()->safe_before);
        $this->assertSame(['name' => 'بعد'], $log->fresh()->safe_after);
        $this->assertSame($user->getMorphClass(), $log->target_type);
        $this->assertNotNull($log->request_id);
    }

    public function test_audit_logs_cannot_be_updated(): void
    {
        $log = app(RecordAudit::class)->handle('test.action');

        $this->expectException(LogicException::class);

        $log->update(['action' => 'tampered']);
    }

    public function test_audit_logs_cannot_be_deleted(): void
    {
        $log = app(RecordAudit::class)->handle('test.action');

        try {
            $log->delete();
            $this->fail('Deleting an audit log should throw.');
        } catch (LogicException) {
            $this->assertDatabaseHas('audit_logs', ['id' => $log->id, 'action' => 'test.action']);
        }
    }

    public function test_audit_is_rolled_back_with_its_transaction(): void
    {
        try {
            DB::transaction(function () {
                app(RecordAudit::class)->handle('test.rolled_back');
                throw new \RuntimeException('fail after audit');
            });
        } catch (\RuntimeException) {
            //
        }

        $this->assertSame(0, AuditLog::where('action', 'test.rolled_back')->count());
    }
}
