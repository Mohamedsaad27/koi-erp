<?php

namespace Tests\Feature\Finance;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Actions\CreateFinancialAccount;
use App\Modules\Finance\Database\Seeders\ChartOfAccountsSeeder;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\FinancialAccount;
use App\Shared\Audit\AuditLog;
use App\Shared\Enums\RecordStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_creates_a_treasury_account_with_its_own_ledger_account(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('finance.financial-accounts.store'), ['name' => 'بنك مصر', 'type' => 'bank'])
            ->assertRedirect(route('finance.financial-accounts.index'))
            ->assertSessionHas('status', 'تمت إضافة حساب الخزينة.');

        $account = FinancialAccount::query()->with('chartAccount.parent')->sole();

        $this->assertSame(FinancialAccountType::Bank, $account->type);
        $this->assertSame('1201', $account->chartAccount->code);
        $this->assertSame('بنك مصر', $account->chartAccount->name_ar);
        $this->assertSame('1200', $account->chartAccount->parent->code);
        $this->assertTrue($account->chartAccount->isPostable());
        $this->assertSame(1, AuditLog::query()->where('action', 'financial_account.created')->count());
    }

    public function test_child_codes_increase_within_the_type_header(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $create = app(CreateFinancialAccount::class);

        $codes = [
            $create->handle('الخزينة', FinancialAccountType::Cash)->chartAccount->code,
            $create->handle('فودافون كاش', FinancialAccountType::Wallet)->chartAccount->code,
            $create->handle('خزينة فرعية', FinancialAccountType::Cash)->chartAccount->code,
        ];

        $this->assertSame(['1101', '1301', '1102'], $codes);
    }

    public function test_store_requires_name_and_type(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('finance.financial-accounts.store'), [])
            ->assertSessionHasErrors([
                'name' => 'حقل اسم الحساب مطلوب.',
                'type' => 'حقل النوع مطلوب.',
            ]);

        $this->assertSame(0, FinancialAccount::query()->count());
    }

    public function test_store_rejects_an_unknown_type(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('finance.financial-accounts.store'), ['name' => 'حساب', 'type' => 'crypto'])
            ->assertSessionHasErrors(['type' => 'القيمة المختارة في النوع غير صالحة.']);
    }

    public function test_update_renames_the_account_and_its_ledger_account_only(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $account = app(CreateFinancialAccount::class)->handle('الخزينة', FinancialAccountType::Cash);

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('finance.financial-accounts.update', $account), ['name' => 'الخزينة الرئيسية', 'type' => 'bank'])
            ->assertRedirect(route('finance.financial-accounts.edit', $account));

        $account->refresh()->load('chartAccount');
        $this->assertSame('الخزينة الرئيسية', $account->name);
        $this->assertSame(FinancialAccountType::Cash, $account->type);
        $this->assertSame('الخزينة الرئيسية', $account->chartAccount->name_ar);
        $this->assertSame('1101', $account->chartAccount->code);
    }

    public function test_archiving_requires_a_reason(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $account = app(CreateFinancialAccount::class)->handle('الخزينة', FinancialAccountType::Cash);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('finance.financial-accounts.archive', $account), [])
            ->assertSessionHasErrors(['reason' => 'حقل السبب مطلوب.']);

        $this->assertTrue($account->fresh()->isActive());
    }

    public function test_archiving_blocks_postings_and_restoring_allows_them_again(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $account = app(CreateFinancialAccount::class)->handle('الخزينة', FinancialAccountType::Cash);
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->post(route('finance.financial-accounts.archive', $account), ['reason' => 'إغلاق الحساب'])
            ->assertRedirect(route('finance.financial-accounts.edit', $account));

        $this->assertSame(RecordStatus::Archived, $account->fresh()->status);
        $this->assertFalse(ChartAccount::query()->findOrFail($account->chart_account_id)->isPostable());
        $this->assertSame('إغلاق الحساب', AuditLog::query()->where('action', 'financial_account.archived')->sole()->reason);

        $this->actingAs($owner)->post(route('finance.financial-accounts.restore', $account));

        $this->assertTrue($account->fresh()->isActive());
        $this->assertTrue(ChartAccount::query()->findOrFail($account->chart_account_id)->isPostable());
    }

    public function test_owner_sees_treasury_accounts_with_arabic_labels(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        app(CreateFinancialAccount::class)->handle('محفظة فودافون', FinancialAccountType::Wallet);

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('finance.financial-accounts.index'))
            ->assertOk()
            ->assertSee('محفظة فودافون')
            ->assertSee('محفظة إلكترونية')
            ->assertDontSeeText('wallet');
    }
}
