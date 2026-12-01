<?php

namespace Tests\Feature\Finance;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Actions\CreateFinancialAccount;
use App\Modules\Finance\Actions\PostJournal;
use App\Modules\Finance\Database\Seeders\ChartOfAccountsSeeder;
use App\Modules\Finance\DTOs\JournalDraft;
use App\Modules\Finance\DTOs\JournalLineDraft;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\JournalEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Finance is owner-only (Phase 2 decision 8): every route is refused to
 * operations staff on the server, and the navigation group is hidden.
 */
class FinanceAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function financeEndpoints(): array
    {
        return [
            'chart index' => ['get', 'finance.accounts.index'],
            'chart edit' => ['get', 'finance.accounts.edit'],
            'chart update' => ['put', 'finance.accounts.update'],
            'treasury index' => ['get', 'finance.financial-accounts.index'],
            'treasury create' => ['get', 'finance.financial-accounts.create'],
            'treasury store' => ['post', 'finance.financial-accounts.store'],
            'treasury edit' => ['get', 'finance.financial-accounts.edit'],
            'treasury update' => ['put', 'finance.financial-accounts.update'],
            'treasury archive' => ['post', 'finance.financial-accounts.archive'],
            'treasury restore' => ['post', 'finance.financial-accounts.restore'],
            'journal index' => ['get', 'finance.journals.index'],
            'journal show' => ['get', 'finance.journals.show'],
        ];
    }

    #[DataProvider('financeEndpoints')]
    public function test_operations_staff_are_denied_every_finance_endpoint(string $method, string $route): void
    {
        [$treasury, $journal] = $this->financeRecords();
        $parameter = match (true) {
            str_starts_with($route, 'finance.accounts.') && ! str_ends_with($route, 'index') => $treasury->chart_account_id,
            str_starts_with($route, 'finance.financial-accounts.') && ! in_array($route, ['finance.financial-accounts.index', 'finance.financial-accounts.create', 'finance.financial-accounts.store'], true) => $treasury,
            $route === 'finance.journals.show' => $journal,
            default => null,
        };

        $this->actingAs(User::factory()->operations()->create())
            ->{$method}(route($route, $parameter), ['name' => 'x', 'name_ar' => 'x', 'type' => 'cash', 'reason' => 'x'])
            ->assertForbidden();

        $this->assertSame(1, FinancialAccount::query()->count());
        $this->assertSame('الخزينة', $treasury->fresh()->name);
        $this->assertTrue($treasury->fresh()->isActive());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('finance.journals.index'))->assertRedirect(route('access.login'));
    }

    public function test_finance_navigation_is_shown_to_the_owner_only(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/')->assertSeeText('القيود اليومية');
        $this->actingAs(User::factory()->operations()->create())->get('/')->assertDontSeeText('القيود اليومية');
    }

    public function test_owner_views_journal_list_and_detail_in_arabic(): void
    {
        [, $journal] = $this->financeRecords();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get(route('finance.journals.index'))
            ->assertOk()
            ->assertSeeText($journal->number)
            ->assertSeeText('5,000.00 ج.م');

        $this->actingAs($owner)
            ->get(route('finance.journals.show', $journal))
            ->assertOk()
            ->assertSeeText('سطور القيد')
            ->assertSeeText('رأس مال المالك')
            ->assertSeeText('مرحّل')
            ->assertDontSeeText('posted');
    }

    public function test_journal_list_ignores_malformed_date_filters(): void
    {
        [, $journal] = $this->financeRecords();

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('finance.journals.index', ['from' => 'abc', 'to' => '2026-13-01']))
            ->assertOk()
            ->assertSeeText($journal->number);
    }

    /**
     * @return array{FinancialAccount, JournalEntry}
     */
    private function financeRecords(): array
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $treasury = app(CreateFinancialAccount::class)->handle('الخزينة', FinancialAccountType::Cash);

        $journal = app(PostJournal::class)->handle(new JournalDraft(
            sourceType: 'test_document',
            sourceId: 1,
            purpose: 'test_posting',
            businessDate: '2026-11-30',
            lines: [
                JournalLineDraft::debit($treasury->chart_account_id, '5000.00'),
                JournalLineDraft::credit(ChartAccount::query()->where('code', '3100')->value('id'), '5000.00'),
            ],
        ));

        return [$treasury, $journal];
    }
}
