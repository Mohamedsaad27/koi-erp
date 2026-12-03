<?php

namespace Tests\Feature\Purchasing;

use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\DTOs\VariantData;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Finance\Actions\CreateFinancialAccount;
use App\Modules\Finance\Database\Seeders\ChartOfAccountsSeeder;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Inventory\Actions\CreateStockLocation;
use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Purchasing\Actions\RecordCashPurchase;
use App\Modules\Purchasing\DTOs\CashPurchase;
use App\Modules\Purchasing\DTOs\CashPurchaseLine;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Suppliers\Models\Supplier;
use Illuminate\Support\Str;

/**
 * Phase 3 fixtures built through the real module actions: seeded chart of
 * accounts, one cash box, the KOI warehouse and variants.
 */
trait BuildsCashPurchases
{
    private function cashBox(): FinancialAccount
    {
        $this->seed(ChartOfAccountsSeeder::class);

        return app(CreateFinancialAccount::class)->handle('الخزنة الرئيسية', FinancialAccountType::Cash);
    }

    private function warehouse(): StockLocation
    {
        return app(CreateStockLocation::class)->handle('المخزن الرئيسي '.Str::random(4), LocationType::Internal, null);
    }

    private function variant(): ProductVariant
    {
        return app(CreateProduct::class)->handle(
            Brand::factory()->create()->id,
            Category::factory()->create()->id,
            'كريم '.Str::random(4),
            null,
            new VariantData(null, null, '150.00', '120.00', 0),
        )->variants->sole();
    }

    /**
     * @param  list<CashPurchaseLine>  $lines
     */
    private function purchase(Supplier $supplier, FinancialAccount $cashBox, StockLocation $warehouse, array $lines, string $reference = 'INV-1', string $date = '2026-12-01'): PurchaseInvoice
    {
        return app(RecordCashPurchase::class)->handle(new CashPurchase(
            operationKey: (string) Str::uuid(),
            supplierId: $supplier->id,
            supplierReference: $reference,
            invoiceDate: $date,
            financialAccountId: $cashBox->id,
            locationId: $warehouse->id,
            lines: $lines,
        ));
    }
}
