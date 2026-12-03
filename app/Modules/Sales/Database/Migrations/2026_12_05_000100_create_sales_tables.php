<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sales orders and their lines (Phase 4A, owner decisions 2026-12-03).
     *
     * 4A stores only the one-step wholesale cash sale: invoice, issue of the goods
     * from the KOI warehouse and cash received together, so the order is completed
     * at save. Website COD orders (4B) add their fulfilment, payment and shipping
     * columns in a later migration. Lines keep SKU/name snapshots and the cost the
     * goods left stock with (historical COGS).
     */
    public function up(): void
    {
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->string('channel', 20);
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('customer_name', 150);
            $table->date('sale_date');
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->char('currency', 3);
            $table->decimal('total', 18, 2);
            $table->decimal('cost_total', 18, 2);
            $table->string('status', 20);
            $table->string('notes', 500)->nullable();
            $table->uuid('operation_key')->unique();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('cancellation_reason', 500)->nullable();
            $table->foreignId('cancellation_journal_id')->nullable()->unique()->constrained('journal_entries')->restrictOnDelete();
            $table->timestamps();

            $table->index(['channel', 'status', 'sale_date']);
            $table->index(['customer_id', 'sale_date']);
        });

        Schema::create('sales_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->restrictOnDelete();
            $table->unsignedSmallInteger('line_no');
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->string('sku', 30);
            $table->string('name', 255);
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 18, 2);
            $table->decimal('discount', 18, 2)->default(0);
            $table->decimal('line_total', 18, 2);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('cost_total', 18, 2);
            $table->timestamps();

            $table->unique(['sales_order_id', 'line_no']);
            $table->unique(['sales_order_id', 'variant_id']);
            $table->index('variant_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sales_orders ADD CONSTRAINT sales_orders_amounts_valid CHECK (total > 0 AND cost_total >= 0)');
            DB::statement('ALTER TABLE sales_items ADD CONSTRAINT sales_items_amounts_valid CHECK (quantity > 0 AND unit_price > 0 AND discount >= 0 AND line_total > 0 AND cost_total >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_items');
        Schema::dropIfExists('sales_orders');
    }
};
