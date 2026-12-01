<?php

namespace Tests\Feature\Finance;

use App\Modules\Finance\Actions\CreateFinancialAccount;
use App\Modules\Finance\Actions\PostJournal;
use App\Modules\Finance\Database\Seeders\ChartOfAccountsSeeder;
use App\Modules\Finance\DTOs\JournalDraft;
use App\Modules\Finance\DTOs\JournalLineDraft;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Enums\JournalStatus;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Finance\Models\JournalLine;
use App\Shared\Audit\AuditLog;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class PostJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_balanced_journal_is_posted_with_number_lines_and_audit(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        // Worked example: buy 10 units at 80 EGP on account.
        $entry = $this->postDraft($this->draft([
            JournalLineDraft::debit($this->accountId('1500'), '800.00'),
            JournalLineDraft::credit($this->accountId('2100'), '800', 'فاتورة المورد'),
        ]));

        $this->assertSame('JE-2026-000001', $entry->number);
        $this->assertSame(JournalStatus::Posted, $entry->status);
        $this->assertSame('EGP', $entry->currency);
        $this->assertNotNull($entry->posted_at);
        $this->assertSame(
            [[1, '1500', '800.00', '0.00'], [2, '2100', '0.00', '800.00']],
            JournalLine::query()->with('account')->orderBy('line_no')->get()
                ->map(fn (JournalLine $line) => [$line->line_no, $line->account->code, $line->debit, $line->credit])->all(),
        );
        $this->assertSame(1, AuditLog::query()->where('action', 'journal.posted')->where('target_id', $entry->id)->count());
    }

    public function test_entry_number_uses_the_business_date_year(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        $entry = $this->postDraft($this->draft($this->balancedLines(), businessDate: '2025-12-31'));

        $this->assertSame('JE-2025-000001', $entry->number);
    }

    public function test_unbalanced_journal_is_rejected_without_side_effects(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        try {
            $this->postDraft($this->draft([
                JournalLineDraft::debit($this->accountId('1500'), '800.00'),
                JournalLineDraft::credit($this->accountId('2100'), '799.99'),
            ]));
            $this->fail('An unbalanced journal was posted.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('JOURNAL_UNBALANCED', $e->errorCode());
            $this->assertSame('القيد غير متوازن: إجمالي المدين لا يساوي إجمالي الدائن.', $e->getMessage());
        }

        $this->assertSame(0, JournalEntry::query()->count());
        $this->assertSame(0, JournalLine::query()->count());
        $this->assertSame('JE-2026-000001', $this->postDraft($this->draft($this->balancedLines()))->number);
    }

    /**
     * @return array<string, array{list<array{0: string, 1: string, 2: string}>, string}>
     */
    public static function invalidLines(): array
    {
        return [
            'single line' => [[['1500', '100.00', '0']], 'JOURNAL_TOO_FEW_LINES'],
            'line with both sides' => [[['1500', '100.00', '100.00'], ['2100', '0', '0.01']], 'JOURNAL_LINE_SIDES'],
            'line with neither side' => [[['1500', '0', '0'], ['2100', '0', '0']], 'JOURNAL_LINE_SIDES'],
            'negative amount' => [[['1500', '-100.00', '0'], ['2100', '0', '-100.00']], 'JOURNAL_LINE_SIDES'],
            'three decimals' => [[['1500', '100.005', '0'], ['2100', '0', '100.005']], 'JOURNAL_INVALID_AMOUNT'],
            'exponent notation' => [[['1500', '1e2', '0'], ['2100', '0', '100']], 'JOURNAL_INVALID_AMOUNT'],
        ];
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string}>  $lines
     */
    #[DataProvider('invalidLines')]
    public function test_malformed_lines_are_rejected(array $lines, string $expectedCode): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        $drafts = array_map(fn (array $line) => new JournalLineDraft($this->accountId($line[0]), $line[1], $line[2]), $lines);

        try {
            $this->postDraft($this->draft($drafts));
            $this->fail('A malformed journal was posted.');
        } catch (BusinessRuleException $e) {
            $this->assertSame($expectedCode, $e->errorCode());
        }

        $this->assertSame(0, JournalEntry::query()->count());
    }

    #[TestWith(['2026-02-30'])]
    #[TestWith(['abc'])]
    #[TestWith(['30/11/2026'])]
    public function test_invalid_business_date_is_rejected(string $businessDate): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        try {
            $this->postDraft($this->draft($this->balancedLines(), businessDate: $businessDate));
            $this->fail('A journal with an invalid business date was posted.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('JOURNAL_INVALID_DATE', $e->errorCode());
            $this->assertSame('تاريخ القيد غير صالح.', $e->getMessage());
        }
    }

    public function test_header_account_cannot_receive_postings(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        $this->assertPostingRejected([
            JournalLineDraft::debit($this->accountId('1100'), '50.00'),
            JournalLineDraft::credit($this->accountId('3100'), '50.00'),
        ], 'JOURNAL_ACCOUNT_NOT_POSTABLE');
    }

    public function test_archived_account_cannot_receive_postings(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        ChartAccount::query()->where('code', '6900')->update(['status' => RecordStatus::Archived->value]);

        $this->assertPostingRejected([
            JournalLineDraft::debit($this->accountId('6900'), '50.00'),
            JournalLineDraft::credit($this->accountId('2200'), '50.00'),
        ], 'JOURNAL_ACCOUNT_NOT_POSTABLE');
    }

    public function test_unknown_account_is_rejected(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        $this->assertPostingRejected([
            JournalLineDraft::debit(999999, '50.00'),
            JournalLineDraft::credit($this->accountId('2200'), '50.00'),
        ], 'JOURNAL_ACCOUNT_NOT_POSTABLE');
    }

    public function test_treasury_ledger_account_accepts_postings(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $cash = app(CreateFinancialAccount::class)->handle('الخزينة الرئيسية', FinancialAccountType::Cash);

        // Capital contributed (no P&L impact).
        $entry = $this->postDraft($this->draft([
            JournalLineDraft::debit($cash->chart_account_id, '10000.00'),
            JournalLineDraft::credit($this->accountId('3100'), '10000.00'),
        ]));

        $this->assertTrue($entry->exists);
    }

    public function test_repeating_the_same_posting_returns_the_original_entry(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $draft = $this->draft($this->balancedLines());

        $first = $this->postDraft($draft);
        $second = $this->postDraft($draft);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, JournalEntry::query()->count());
        $this->assertSame(2, JournalLine::query()->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'journal.posted')->count());
    }

    public function test_same_source_with_different_lines_is_a_conflict(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $this->postDraft($this->draft($this->balancedLines('100.00')));

        try {
            $this->postDraft($this->draft($this->balancedLines('120.00')));
            $this->fail('A conflicting posting was accepted.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('JOURNAL_CONFLICT', $e->errorCode());
        }

        $this->assertSame(1, JournalEntry::query()->count());
        $this->assertSame(['100.00', '100.00'], JournalLine::query()->orderBy('id')->get()->map(fn ($line) => $line->debit === '0.00' ? $line->credit : $line->debit)->all());
    }

    public function test_new_posting_version_is_a_separate_entry(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        $this->postDraft($this->draft($this->balancedLines('100.00')));
        $replacement = $this->postDraft($this->draft($this->balancedLines('120.00'), version: 2));

        $this->assertSame(2, $replacement->posting_version);
        $this->assertSame(2, JournalEntry::query()->count());
    }

    public function test_failure_after_posting_rolls_back_the_whole_operation(): void
    {
        // T08: a later failure in the same business transaction leaves no journal behind.
        $this->seed(ChartOfAccountsSeeder::class);

        try {
            DB::transaction(function () {
                $this->postDraft($this->draft($this->balancedLines()));

                throw new RuntimeException('Stock update failed.');
            });
        } catch (RuntimeException) {
            // Expected.
        }

        $this->assertSame(0, JournalEntry::query()->count());
        $this->assertSame(0, JournalLine::query()->count());
        $this->assertSame(0, AuditLog::query()->where('action', 'journal.posted')->count());
    }

    public function test_posted_entry_cannot_be_updated(): void
    {
        // T22
        $this->seed(ChartOfAccountsSeeder::class);
        $entry = $this->postDraft($this->draft($this->balancedLines()));

        $this->expectException(LogicException::class);

        $entry->forceFill(['description' => 'تعديل'])->save();
    }

    public function test_posted_entry_cannot_be_deleted(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $entry = $this->postDraft($this->draft($this->balancedLines()));

        $this->expectException(LogicException::class);

        $entry->delete();
    }

    public function test_posted_line_cannot_be_changed(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $this->postDraft($this->draft($this->balancedLines()));

        $this->expectException(LogicException::class);

        JournalLine::query()->firstOrFail()->forceFill(['debit' => '1.00'])->save();
    }

    public function test_database_rejects_a_line_with_both_sides(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $entry = $this->postDraft($this->draft($this->balancedLines()));

        $this->expectException(QueryException::class);

        DB::table('journal_lines')->insert([
            'journal_entry_id' => $entry->id,
            'line_no' => 3,
            'account_id' => $this->accountId('1500'),
            'debit' => '5.00',
            'credit' => '5.00',
        ]);
    }

    public function test_account_code_is_locked_after_the_first_posting(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $this->postDraft($this->draft($this->balancedLines()));

        $this->expectException(LogicException::class);

        ChartAccount::query()->where('code', '6300')->firstOrFail()->forceFill(['code' => '6399'])->save();
    }

    /**
     * @param  list<JournalLineDraft>  $lines
     */
    private function assertPostingRejected(array $lines, string $expectedCode): void
    {
        try {
            $this->postDraft($this->draft($lines));
            $this->fail('The posting was accepted.');
        } catch (BusinessRuleException $e) {
            $this->assertSame($expectedCode, $e->errorCode());
        }

        $this->assertSame(0, JournalEntry::query()->count());
    }

    /**
     * @return list<JournalLineDraft>
     */
    private function balancedLines(string $amount = '250.00'): array
    {
        return [
            JournalLineDraft::debit($this->accountId('6300'), $amount),
            JournalLineDraft::credit($this->accountId('2200'), $amount),
        ];
    }

    /**
     * @param  list<JournalLineDraft>  $lines
     */
    private function draft(array $lines, string $businessDate = '2026-11-30', int $version = 1): JournalDraft
    {
        return new JournalDraft(
            sourceType: 'test_document',
            sourceId: 42,
            purpose: 'test_posting',
            businessDate: $businessDate,
            lines: $lines,
            version: $version,
        );
    }

    private function postDraft(JournalDraft $draft): JournalEntry
    {
        return app(PostJournal::class)->handle($draft);
    }

    private function accountId(string $code): int
    {
        return ChartAccount::query()->where('code', $code)->value('id');
    }
}
