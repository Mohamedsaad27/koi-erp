<?php

namespace Tests\Feature\Finance;

use App\Modules\Finance\Actions\PostJournal;
use App\Modules\Finance\Actions\ReverseJournal;
use App\Modules\Finance\Database\Seeders\ChartOfAccountsSeeder;
use App\Modules\Finance\DTOs\JournalDraft;
use App\Modules\Finance\DTOs\JournalLineDraft;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Finance\Models\JournalLine;
use App\Shared\Audit\AuditLog;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReverseJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_reversal_posts_a_linked_opposite_entry_and_keeps_the_original(): void
    {
        $original = $this->postOriginal();

        $reversal = app(ReverseJournal::class)->handle($original, '2026-12-01', 'خطأ في الحساب');

        $this->assertSame($original->id, $reversal->reversal_of_id);
        $this->assertSame('JE-2026-000002', $reversal->number);
        $this->assertSame(
            [['6300', '0.00', '250.00'], ['2200', '250.00', '0.00']],
            $reversal->lines()->with('account')->get()->map(fn (JournalLine $line) => [$line->account->code, $line->debit, $line->credit])->all(),
        );
        $this->assertSame(
            [['6300', '250.00', '0.00'], ['2200', '0.00', '250.00']],
            $original->lines()->with('account')->get()->map(fn (JournalLine $line) => [$line->account->code, $line->debit, $line->credit])->all(),
        );
        $this->assertSame('خطأ في الحساب', AuditLog::query()->where('action', 'journal.reversed')->sole()->reason);
    }

    public function test_journal_cannot_be_reversed_twice(): void
    {
        $original = $this->postOriginal();
        app(ReverseJournal::class)->handle($original, '2026-12-01', 'خطأ');

        $this->assertReversalRejected($original, 'JOURNAL_ALREADY_REVERSED');
        $this->assertSame(2, JournalEntry::query()->count());
    }

    public function test_a_reversal_cannot_itself_be_reversed(): void
    {
        $reversal = app(ReverseJournal::class)->handle($this->postOriginal(), '2026-12-01', 'خطأ');

        $this->assertReversalRejected($reversal, 'JOURNAL_REVERSE_REVERSAL');
    }

    public function test_reversal_requires_a_reason(): void
    {
        $original = $this->postOriginal();

        $this->assertReversalRejected($original, 'JOURNAL_REASON_REQUIRED', reason: '  ');
        $this->assertSame(1, JournalEntry::query()->count());
    }

    private function assertReversalRejected(JournalEntry $entry, string $expectedCode, string $reason = 'خطأ'): void
    {
        try {
            app(ReverseJournal::class)->handle($entry, '2026-12-01', $reason);
            $this->fail('The reversal was accepted.');
        } catch (BusinessRuleException $e) {
            $this->assertSame($expectedCode, $e->errorCode());
        }
    }

    private function postOriginal(): JournalEntry
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $accountId = fn (string $code) => ChartAccount::query()->where('code', $code)->value('id');

        return app(PostJournal::class)->handle(new JournalDraft(
            sourceType: 'test_document',
            sourceId: 7,
            purpose: 'test_posting',
            businessDate: '2026-11-30',
            lines: [
                JournalLineDraft::debit($accountId('6300'), '250.00'),
                JournalLineDraft::credit($accountId('2200'), '250.00'),
            ],
        ));
    }
}
