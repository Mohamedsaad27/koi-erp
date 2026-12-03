<?php

namespace Database\Seeders;

use App\Modules\Access\Enums\UserRole;
use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\Actions\CreateVariant;
use App\Modules\Catalog\Actions\SaveBrand;
use App\Modules\Catalog\Actions\SaveCategory;
use App\Modules\Catalog\DTOs\VariantData;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Customers\Actions\SaveCustomer;
use App\Modules\Customers\Enums\CustomerType;
use App\Modules\Finance\Actions\CreateFinancialAccount;
use App\Modules\Finance\Database\Seeders\ChartOfAccountsSeeder;
use App\Modules\Finance\Enums\FinancialAccountType;
use App\Modules\Inventory\Actions\CreateStockLocation;
use App\Modules\Inventory\Database\Seeders\SystemLocationsSeeder;
use App\Modules\Inventory\Enums\LocationType;
use App\Modules\Suppliers\Actions\SaveSupplier;
use App\Modules\Suppliers\Actions\SaveSupplierOffer;
use App\Modules\Suppliers\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Realistic DEMO data for manual testing on a local/development database.
 *
 * Never part of DatabaseSeeder and refused in production. Run explicitly:
 *   php artisan db:seed --class=DemoDataSeeder
 *
 * Everything is created through the module actions (generated SKUs, audit
 * trail, owner-only costs), exactly as the screens would. No staff accounts
 * are seeded (Phase 1 decision); supplier costs are recorded as the first
 * active owner, so create the owner first with `php artisan koi:create-owner`.
 * Names, phones and prices are invented; phones use the 0100000xxxx range.
 * No journals are posted: posting events are not built yet.
 */
class DemoDataSeeder extends Seeder
{
    /** A brand that exists only in demo data marks an already-seeded database. */
    private const MARKER_BRAND = 'كوي';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('بيانات التجربة لا تُزرع على بيئة الإنتاج.');

            return;
        }

        if (Brand::query()->where('name', self::MARKER_BRAND)->exists()) {
            $this->command?->warn('بيانات التجربة موجودة بالفعل؛ لم يتم تغيير شيء.');

            return;
        }

        $owner = User::query()->where('role', UserRole::Owner->value)->where('status', UserStatus::Active->value)->orderBy('id')->first();

        if ($owner === null) {
            $this->command?->error('لا يوجد مالك نشط. أنشئ المالك أولًا: php artisan koi:create-owner');

            return;
        }

        // Act as the owner so the audit trail has an actor and quoted costs are allowed.
        Auth::setUser($owner);

        $this->call([ChartOfAccountsSeeder::class, SystemLocationsSeeder::class]);

        DB::transaction(function () {
            $categories = $this->categories();
            $variants = $this->products($this->brands(), $categories);
            $this->suppliersWithOffers($variants);
            $this->locations();
            $this->customers();
            $this->treasuryAccounts();
        });

        $this->command?->info('تمت إضافة بيانات التجربة.');
    }

    /**
     * @return array<string, int>
     */
    private function brands(): array
    {
        $save = app(SaveBrand::class);
        $brands = [];

        $names = [self::MARKER_BRAND, 'لومينا', 'نقاء', 'زهرة النيل', 'دِرما بلس',
            'دوف', 'ديزار', 'ديرما رول', 'افريكانا', 'بيندولين', 'زيرو فريز', 'وان بوند'];

        foreach ($names as $name) {
            $brands[$name] = $save->handle(null, $name)->id;
        }

        return $brands;
    }

    /**
     * @return array<string, int>
     */
    private function categories(): array
    {
        $save = app(SaveCategory::class);
        $tree = [
            'العناية بالبشرة' => ['سيروم', 'مرطبات', 'غسول ومنظفات', 'واقي شمس', 'أدوات العناية'],
            'العناية بالشعر' => ['شامبو', 'زيوت الشعر', 'ماسكات الشعر', 'سيروم الشعر', 'بلسم'],
            'المكياج' => ['أحمر شفاه', 'كريم أساس', 'ماسكارا'],
            'العناية بالجسم' => ['لوشن الجسم', 'مزيل عرق', 'سائل استحمام', 'صابون', 'عطور وبودي سبلاش'],
        ];
        $ids = [];

        foreach ($tree as $main => $children) {
            $parentId = $save->handle(null, $main, null)->id;

            foreach ($children as $child) {
                $ids[$child] = $save->handle(null, $child, $parentId)->id;
            }
        }

        return $ids;
    }

    /**
     * Products with their variants: [brand, sub-category, name, description,
     * variants: [variant name|null, retail, wholesale, minimum stock, barcode|null]].
     *
     * @param  array<string, int>  $brands
     * @param  array<string, int>  $categories
     * @return array<string, ProductVariant> keyed by "product|variant"
     */
    private function products(array $brands, array $categories): array
    {
        $catalog = [
            ['كوي', 'سيروم', 'سيروم فيتامين سي 15%', 'سيروم مضاد للأكسدة لتفتيح البشرة وتوحيد لونها.', [
                ['30 مل', '450', '360', 10, '6223000100011'],
                ['50 مل', '650', '520', 10, '6223000100028'],
            ]],
            ['كوي', 'سيروم', 'سيروم هيالورونيك أسيد', 'ترطيب عميق لجميع أنواع البشرة.', [
                ['30 مل', '420', '335', 10, '6223000100035'],
            ]],
            ['كوي', 'سيروم', 'سيروم نياسيناميد 10%', 'لتقليل المسام وضبط الإفرازات الدهنية.', [
                ['30 مل', '390', '310', 10, '6223000100042'],
            ]],
            ['كوي', 'مرطبات', 'كريم مرطب للبشرة الجافة', null, [
                ['50 مل', '320', '255', 15, '6223000100059'],
                ['100 مل', '540', '430', 8, '6223000100066'],
            ]],
            ['كوي', 'واقي شمس', 'واقي شمس SPF 50', 'واقي شمس خفيف غير دهني.', [
                ['50 مل', '480', '385', 12, '6223000100073'],
            ]],
            ['نقاء', 'غسول ومنظفات', 'غسول الوجه بالصبار', null, [
                ['150 مل', '210', '165', 20, '6223000200017'],
                ['250 مل', '310', '245', 12, '6223000200024'],
            ]],
            ['نقاء', 'غسول ومنظفات', 'ماء ميسيلار', null, [
                ['250 مل', '260', '205', 15, null],
            ]],
            ['زهرة النيل', 'زيوت الشعر', 'زيت الأرجان للشعر', 'زيت أرجان مغربي خالص.', [
                ['50 مل', '280', '220', 10, '6223000300014'],
            ]],
            ['زهرة النيل', 'شامبو', 'شامبو بالكيراتين', null, [
                ['400 مل', '230', '180', 20, '6223000300021'],
            ]],
            ['زهرة النيل', 'ماسكات الشعر', 'ماسك الشعر بزبدة الشيا', null, [
                ['300 جم', '260', '205', 10, null],
            ]],
            ['لومينا', 'أحمر شفاه', 'أحمر شفاه مطفي', 'ثبات يدوم طوال اليوم.', [
                ['درجة 01 وردي', '185', '145', 6, '6223000400011'],
                ['درجة 02 نود', '185', '145', 6, '6223000400028'],
                ['درجة 03 أحمر', '185', '145', 6, '6223000400035'],
            ]],
            ['لومينا', 'كريم أساس', 'كريم أساس سائل', null, [
                ['فاتح 110', '395', '315', 5, '6223000400042'],
                ['متوسط 220', '395', '315', 5, '6223000400059'],
            ]],
            ['لومينا', 'ماسكارا', 'ماسكارا مقاومة للماء', null, [
                [null, '240', '190', 8, '6223000400066'],
            ]],
            ['دِرما بلس', 'لوشن الجسم', 'لوشن الجسم باليوريا 10%', 'للبشرة شديدة الجفاف.', [
                ['200 مل', '275', '215', 10, '6223000500018'],
            ]],
            ['دِرما بلس', 'مزيل عرق', 'مزيل عرق رول أون', null, [
                [null, '145', '112.5', 25, '6223000500025'],
            ]],
            // Pharmacy range. Prices are placeholders to be corrected by the owner;
            // the Zero Freeze and One Bond wholesale prices match a real pharmacy invoice.
            ['دوف', 'مزيل عرق', 'دوف سبراي', null, [
                ['150 مل أوريجنال', '165', '135', 10, null],
                ['150 مل رمان', '165', '135', 10, null],
            ]],
            ['ديزار', 'سيروم', 'ديزار سيرم للبشرة فيتامين سي', null, [
                ['30 مل', '350', '280', 5, null],
            ]],
            ['ديرما رول', 'أدوات العناية', 'ديرما رول', null, [
                ['مقاس 0.75 مل', '220', '175', 5, null],
                ['مقاس 1 مل', '220', '175', 5, null],
            ]],
            ['افريكانا', 'بلسم', 'افريكانا ليف ان بلسم بالزبدة', null, [
                ['225 مل', '190', '150', 5, null],
            ]],
            ['افريكانا', 'ماسكات الشعر', 'افريكانا ماسك الشعر', null, [
                ['225 مل', '210', '165', 5, null],
            ]],
            ['بيندولين', 'سائل استحمام', 'بيندولين سائل استحمام', null, [
                ['300 مل', '140', '110', 5, null],
            ]],
            ['افريكانا', 'صابون', 'افريكانا صابون مغربي', null, [
                ['300 جم', '120', '95', 5, null],
            ]],
            ['افريكانا', 'شامبو', 'افريكانا شامبو', null, [
                ['225 جم', '180', '140', 5, null],
            ]],
            ['زيرو فريز', 'سيروم الشعر', 'زيرو فريز سيرم الشعر بالكيراتين', null, [
                ['148 مل', '350', '278', 5, null],
            ]],
            ['زيرو فريز', 'سيروم الشعر', 'زيرو فريز سيرم الشعر بزبدة الشيا', null, [
                ['148 مل', '350', '278', 5, null],
            ]],
            ['وان بوند', 'غسول ومنظفات', 'وان بوند غسول مطهر للرجال', null, [
                ['300 مل', '250', '200', 5, null],
            ]],
            ['وان بوند', 'سائل استحمام', 'وان بوند سائل استحمام 3×1', null, [
                ['500 مل', '250', '200', 5, null],
            ]],
            ['وان بوند', 'عطور وبودي سبلاش', 'وان بوند بودي سبلاش', null, [
                ['200 مل', '250', '200', 5, null],
            ]],
            ['وان بوند', 'عطور وبودي سبلاش', 'وان بوند برفان', null, [
                ['100 مل', '300', '240', 5, null],
            ]],
        ];

        $createProduct = app(CreateProduct::class);
        $createVariant = app(CreateVariant::class);
        $variants = [];

        foreach ($catalog as [$brand, $category, $name, $description, $variantRows]) {
            $first = array_shift($variantRows);
            $product = $createProduct->handle($brands[$brand], $categories[$category], $name, $description, $this->variantData($first));
            $variants[$name.'|'.($first[0] ?? '')] = $product->variants->first();

            foreach ($variantRows as $row) {
                $variants[$name.'|'.($row[0] ?? '')] = $createVariant->handle($product, $this->variantData($row));
            }
        }

        return $variants;
    }

    /**
     * @param  array{0: string|null, 1: string, 2: string, 3: int, 4: string|null}  $row
     */
    private function variantData(array $row): VariantData
    {
        return new VariantData($row[0], $row[4], $row[1], $row[2], $row[3]);
    }

    /**
     * Suppliers and their indicative offers: [variant key, supplier SKU, quoted cost, indicative qty, confirmed].
     *
     * @param  array<string, ProductVariant>  $variants
     * @return array<string, Supplier>
     */
    private function suppliersWithOffers(array $variants): array
    {
        $saveSupplier = app(SaveSupplier::class);
        $saveOffer = app(SaveSupplierOffer::class);

        $suppliers = [
            'مصنع الريادة لمستحضرات التجميل' => ['01000000101', 'المنطقة الصناعية، مدينة 6 أكتوبر، الجيزة', [
                ['سيروم فيتامين سي 15%|30 مل', 'RD-VC30', '210', 300, true],
                ['سيروم فيتامين سي 15%|50 مل', 'RD-VC50', '295.5', 150, true],
                ['سيروم هيالورونيك أسيد|30 مل', 'RD-HA30', '190', 200, true],
                ['سيروم نياسيناميد 10%|30 مل', 'RD-NI30', '172.25', 180, false],
                ['كريم مرطب للبشرة الجافة|50 مل', 'RD-MC50', '140', 250, true],
                ['كريم مرطب للبشرة الجافة|100 مل', 'RD-MC100', '235', 120, false],
                ['واقي شمس SPF 50|50 مل', 'RD-SS50', '220', 90, true],
            ]],
            'شركة النيل للتوزيع' => ['01000000102', 'شارع الجمهورية، وسط البلد، القاهرة', [
                ['غسول الوجه بالصبار|150 مل', 'NL-4410', '92', 400, true],
                ['غسول الوجه بالصبار|250 مل', 'NL-4411', '138', 260, true],
                ['ماء ميسيلار|250 مل', 'NL-4420', '118.75', 150, false],
                ['مزيل عرق رول أون|', 'NL-5001', '61', 600, true],
                ['لوشن الجسم باليوريا 10%|200 مل', 'NL-5010', '124', 140, false],
                // The same product from a second supplier at a different cost (BR-CAT-04).
                ['سيروم فيتامين سي 15%|30 مل', 'NL-VC30', '225', 80, false],
            ]],
            'مؤسسة الشفاء للمستلزمات' => ['01000000103', 'سموحة، الإسكندرية', [
                ['زيت الأرجان للشعر|50 مل', 'SH-AR50', '128', 120, true],
                ['شامبو بالكيراتين|400 مل', 'SH-KS400', '98.5', 300, true],
                ['ماسك الشعر بزبدة الشيا|300 جم', 'SH-SB300', '112', 100, false],
            ]],
            'بيوتي هاوس للاستيراد' => ['01000000104', 'المعادي، القاهرة', [
                ['أحمر شفاه مطفي|درجة 01 وردي', 'BH-LP01', '78', 60, true],
                ['أحمر شفاه مطفي|درجة 02 نود', 'BH-LP02', '78', 45, true],
                ['أحمر شفاه مطفي|درجة 03 أحمر', 'BH-LP03', '78', 0, true],
                ['كريم أساس سائل|فاتح 110', 'BH-FD110', '172', 30, false],
                ['كريم أساس سائل|متوسط 220', 'BH-FD220', '172', 25, false],
                ['ماسكارا مقاومة للماء|', 'BH-MS01', '101.5', 70, true],
            ]],
        ];

        $created = [];

        foreach ($suppliers as $name => [$phone, $address, $offers]) {
            $supplier = $saveSupplier->handle(null, $name, $phone, $address);
            $created[$name] = $supplier;

            foreach ($offers as [$variantKey, $supplierSku, $cost, $quantity, $confirmed]) {
                $saveOffer->handle($supplier, null, $variants[$variantKey]->id, $supplierSku, $quantity, $confirmed, $cost);
            }
        }

        return $created;
    }

    /**
     * KOI's single own warehouse (owner decision 2026-12-02: purchased goods are
     * kept in KOI's warehouse, not at suppliers).
     */
    private function locations(): void
    {
        app(CreateStockLocation::class)->handle('مخزن كوي الرئيسي', LocationType::Internal, null);
    }

    private function customers(): void
    {
        $save = app(SaveCustomer::class);

        $customers = [
            [CustomerType::Pharmacy, 'صيدلية الشفاء', '01000000201', 'ش عباس العقاد، مدينة نصر، القاهرة'],
            [CustomerType::Pharmacy, 'صيدلية النهار', '01100000202', 'ش التسعين، التجمع الخامس، القاهرة الجديدة'],
            [CustomerType::Pharmacy, 'صيدلية د. منى', '01200000203', 'ميدان الحجاز، مصر الجديدة، القاهرة'],
            [CustomerType::Pharmacy, 'صيدليات الأمل', '01500000204', 'ش فؤاد، محطة الرمل، الإسكندرية'],
            [CustomerType::Pharmacy, 'صيدلية الحياة', null, 'ش الجلاء، المنصورة'],
            [CustomerType::Individual, 'سارة محمود', '01000000301', 'المعادي، القاهرة'],
            [CustomerType::Individual, 'ندى أحمد', '01100000302', 'الشيخ زايد، الجيزة'],
            [CustomerType::Individual, 'مريم حسن', '01200000303', 'سيدي جابر، الإسكندرية'],
            [CustomerType::Individual, 'آية مصطفى', '01500000304', 'طنطا، الغربية'],
        ];

        foreach ($customers as [$type, $name, $phone, $address]) {
            $save->handle(null, $type, $name, $phone, $address);
        }
    }

    private function treasuryAccounts(): void
    {
        $create = app(CreateFinancialAccount::class);

        $create->handle('الخزينة الرئيسية', FinancialAccountType::Cash);
        $create->handle('البنك الأهلي - حساب جاري', FinancialAccountType::Bank);
        $create->handle('فودافون كاش', FinancialAccountType::Wallet);
        $create->handle('إنستاباي', FinancialAccountType::Wallet);
    }
}
