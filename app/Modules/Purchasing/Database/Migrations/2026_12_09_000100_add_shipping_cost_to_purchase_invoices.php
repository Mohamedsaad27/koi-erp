<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional shipping cost of a cash purchase invoice (owner decision
     * 2026-12-04): a separate expense (6130) paid from the invoice's treasury
     * account, never added to item cost. `total` stays the goods total (the
     * stock value); the amount paid is total + shipping_cost. Existing invoices
     * get 0.
     */
    public function up(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->decimal('shipping_cost', 18, 2)->default(0)->after('total');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE purchase_invoices ADD CONSTRAINT purchase_invoices_shipping_cost_valid CHECK (shipping_cost >= 0)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE purchase_invoices DROP CHECK purchase_invoices_shipping_cost_valid');
        }

        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->dropColumn('shipping_cost');
        });
    }
};
