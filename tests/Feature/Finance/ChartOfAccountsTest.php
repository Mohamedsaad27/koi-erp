<?php

namespace Tests\Feature\Finance;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Actions\CreateFinancialAccount;
use App\Modules\Finance\Database\Seeders\ChartOfAccountsSeeder;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Models\ChartAccount;
use App\Shared\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChartOfAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_the_proposed_chart_with_non_posting_treasury_headers(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        $this->assertSame(29, ChartAccount::query()->count());
        $this->assertSame(
            ['1100', '1200', '1300'],
            ChartAccount::query()->where('posting_allowed', false)->orderBy('code')->pluck('code')->all(),
        );
        $this->assertSame('المخزون المملوك', ChartAccount::query()->where('code', '1500')->value('name_ar'));
    }

    public function test_reseeding_keeps_existing_rows_unchanged(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        ChartAccount::query()->where('code', '6300')->update(['name_ar' => 'استضافة المواقع']);

        $this->seed(ChartOfAccountsSeeder::class);

        $this->assertSame(29, ChartAccount::query()->count());
        $this->assertSame('استضافة المواقع', ChartAccount::query()->where('code', '6300')->value('name_ar'));
    }

    public function test_owner_renames_an_account_but_cannot_change_its_code(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $account = ChartAccount::query()->where('code', '6300')->firstOrFail();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('finance.accounts.update', $account), ['name_ar' => 'استضافة وخوادم', 'code' => '9999', 'type' => 'revenue'])
            ->assertRedirect(route('finance.accounts.index'));

        $account->refresh();
        $this->assertSame('استضافة وخوادم', $account->name_ar);
        $this->assertSame('6300', $account->code);
        $this->assertSame('expense', $account->type->value);
        $this->assertSame(1, AuditLog::query()->where('action', 'chart_account.renamed')->count());
    }

    public function test_rename_requires_a_name(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $account = ChartAccount::query()->where('code', '6300')->firstOrFail();

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('finance.accounts.update', $account), ['name_ar' => ''])
            ->assertSessionHasErrors(['name_ar' => 'حقل اسم الحساب مطلوب.']);
    }

    public function test_treasury_ledger_account_is_renamed_only_through_its_treasury_account(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);
        $treasury = app(CreateFinancialAccount::class)->handle('الخزينة', FinancialAccountType::Cash);

        $this->actingAs(User::factory()->owner()->create())
            ->from(route('finance.accounts.index'))
            ->put(route('finance.accounts.update', $treasury->chart_account_id), ['name_ar' => 'اسم آخر'])
            ->assertRedirect(route('finance.accounts.index'))
            ->assertSessionHas('error', 'هذا الحساب مرتبط بحساب خزينة؛ عدّل الاسم من شاشة حسابات الخزينة.');

        $this->assertSame('الخزينة', ChartAccount::query()->findOrFail($treasury->chart_account_id)->name_ar);
    }

    public function test_owner_sees_the_chart_in_arabic(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('finance.accounts.index'))
            ->assertOk()
            ->assertSee('دليل الحسابات')
            ->assertSee('تكلفة البضاعة المباعة')
            ->assertSee('حساب تجميعي')
            ->assertDontSeeText('expense');
    }
}
