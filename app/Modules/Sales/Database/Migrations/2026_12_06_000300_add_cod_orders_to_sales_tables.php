<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * COD orders entered manually (Phase 4B, owner decisions 2026-12-03), in the
     * same sales_orders table as wholesale sales (channel = website).
     *
     * - order_date: the day the order was taken (wholesale: the sale date).
     * - sale_date and financial_account_id become nullable: a COD order has no
     *   sale until delivery and no treasury account at all (cash comes later
     *   through the courier, Phase 5).
     * - fulfillment_status is the separate fulfillment dimension (BR-ORD-01);
     *   wholesale rows leave it null.
     * - Line cost is unknown until the goods leave the warehouse, so it becomes
     *   nullable on sales_items.
     * - sales_order_events is the append-only status history (BR-ORD-08).
     */
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->date('order_date')->nullable()->after('customer_name');
            $table->string('customer_phone', 11)->nullable()->after('order_date');
            $table->string('delivery_address', 500)->nullable()->after('customer_phone');
            $table->decimal('shipping_fee', 18, 2)->default(0)->after('total');
            $table->string('fulfillment_status', 20)->nullable()->after('status');
            $table->timestamp('confirmed_at')->nullable()->after('posted_at');
            $table->foreignId('confirmed_by')->nullable()->after('confirmed_at')->constrained('users')->restrictOnDelete();
        });

        DB::table('sales_orders')->whereNull('order_date')->update(['order_date' => DB::raw('sale_date')]);

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->date('order_date')->nullable(false)->change();
            $table->date('sale_date')->nullable()->change();
            $table->unsignedBigInteger('financial_account_id')->nullable()->change();

            $table->index(['channel', 'fulfillment_status']);
        });

        Schema::table('sales_items', function (Blueprint $table) {
            $table->decimal('unit_cost', 18, 4)->nullable()->change();
            $table->decimal('cost_total', 18, 2)->nullable()->change();
        });

        Schema::create('sales_order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->restrictOnDelete();
            $table->string('event', 40);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('from_fulfillment', 20)->nullable();
            $table->string('to_fulfillment', 20)->nullable();
            $table->string('reason', 500)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['sales_order_id', 'id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sales_orders ADD CONSTRAINT sales_orders_shipping_fee_valid CHECK (shipping_fee >= 0 AND shipping_fee < total)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_order_events');

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sales_orders DROP CHECK sales_orders_shipping_fee_valid');
        }

        Schema::table('sales_items', function (Blueprint $table) {
            $table->decimal('unit_cost', 18, 4)->nullable(false)->change();
            $table->decimal('cost_total', 18, 2)->nullable(false)->change();
        });

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropIndex(['channel', 'fulfillment_status']);
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropColumn(['order_date', 'customer_phone', 'delivery_address', 'shipping_fee', 'fulfillment_status', 'confirmed_at']);
        });
    }
};
