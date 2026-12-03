<?php

namespace App\Modules\Finance\Database\Seeders;

use App\Modules\Finance\Enums\AccountType;
use App\Modules\Finance\Enums\NormalBalance;
use App\Modules\Finance\Models\ChartAccount;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Seeder;

/**
 * Reference chart of accounts: the PROPOSED seed in ACCOUNTING_RULES.md §2,
 * pending accountant approval. No tax accounts until a tax design is approved.
 *
 * Safe to re-run: missing codes are created, existing rows are never changed
 * (an owner may have renamed them). 1100/1200/1300 are non-posting headers;
 * each treasury account gets its own child account under them.
 */
class ChartOfAccountsSeeder extends Seeder
{
    /**
     * @var list<array{0: string, 1: string, 2: AccountType, 3: NormalBalance, 4: bool}>
     */
    private const ACCOUNTS = [
        ['1100', 'النقدية', AccountType::Asset, NormalBalance::Debit, false],
        ['1200', 'البنوك', AccountType::Asset, NormalBalance::Debit, false],
        ['1300', 'المحافظ الإلكترونية', AccountType::Asset, NormalBalance::Debit, false],
        ['1400', 'مستحقات شركات الشحن', AccountType::Asset, NormalBalance::Debit, true],
        ['1450', 'مستحقات العملاء', AccountType::Asset, NormalBalance::Debit, true],
        ['1500', 'المخزون المملوك', AccountType::Asset, NormalBalance::Debit, true],
        ['1510', 'مخزون في الطريق', AccountType::Asset, NormalBalance::Debit, true],
        ['1550', 'دفعات مقدمة للموردين', AccountType::Asset, NormalBalance::Debit, true],
        ['1560', 'الحساب الوسيط للمشتريات', AccountType::Asset, NormalBalance::Either, true],
        ['2100', 'دائنو الموردين', AccountType::Liability, NormalBalance::Credit, true],
        ['2200', 'دائنو المصروفات وشركات الشحن', AccountType::Liability, NormalBalance::Credit, true],
        ['2300', 'التزامات رد المبالغ للعملاء', AccountType::Liability, NormalBalance::Credit, true],
        ['3100', 'رأس مال المالك', AccountType::Equity, NormalBalance::Credit, true],
        ['3200', 'مسحوبات المالك', AccountType::Equity, NormalBalance::Debit, true],
        ['3300', 'حقوق ملكية افتتاحية وأرباح محتجزة', AccountType::Equity, NormalBalance::Credit, true],
        ['4100', 'مبيعات الموقع', AccountType::Revenue, NormalBalance::Credit, true],
        ['4200', 'مبيعات الجملة', AccountType::Revenue, NormalBalance::Credit, true],
        ['4300', 'إيراد الشحن', AccountType::Revenue, NormalBalance::Credit, true],
        ['4400', 'مردودات ومسموحات المبيعات', AccountType::Revenue, NormalBalance::Debit, true],
        ['5000', 'تكلفة البضاعة المباعة', AccountType::Expense, NormalBalance::Debit, true],
        ['5100', 'شطب المخزون', AccountType::Expense, NormalBalance::Debit, true],
        ['6100', 'مصروفات التوصيل', AccountType::Expense, NormalBalance::Debit, true],
        ['6110', 'رسوم التحصيل عند الاستلام', AccountType::Expense, NormalBalance::Debit, true],
        ['6120', 'مصروفات شحن المرتجعات', AccountType::Expense, NormalBalance::Debit, true],
        ['6130', 'مصروفات شحن المشتريات', AccountType::Expense, NormalBalance::Debit, true],
        ['6200', 'مصروفات التغليف', AccountType::Expense, NormalBalance::Debit, true],
        ['6300', 'مصروفات الاستضافة', AccountType::Expense, NormalBalance::Debit, true],
        ['6400', 'مصروفات التطوير', AccountType::Expense, NormalBalance::Debit, true],
        ['6500', 'مصروفات التسويق', AccountType::Expense, NormalBalance::Debit, true],
        ['6900', 'مصروفات تشغيل أخرى', AccountType::Expense, NormalBalance::Debit, true],
    ];

    public function run(): void
    {
        foreach (self::ACCOUNTS as [$code, $name, $type, $normalBalance, $postingAllowed]) {
            ChartAccount::query()->firstOrCreate(['code' => $code], [
                'name_ar' => $name,
                'type' => $type,
                'normal_balance' => $normalBalance,
                'posting_allowed' => $postingAllowed,
                'is_system' => true,
                'status' => RecordStatus::Active,
            ]);
        }
    }
}
