<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sales returns and refunds (Phase 4C, owner decisions 2026-12-03).
     *
     * - sales_returns: one document per return, received and inspected in one
     *   step. settlement says what happens to the money: refund_now (paid at once
     *   from a treasury account), refund_later (owed to the customer, 2300) or
     *   not_paid (COD goods refused at the door: the courier receivable 1400 is
     *   reduced). refund_due is what may be refunded (0 for not_paid);
     *   refunded_total grows with each refund and never exceeds it.
     * - sales_return_items: one row per original sales line and condition, with
     *   the price and cost snapshots taken from that line (residual to the last
     *   return of the line).
     * - sales_refunds: each payment of a refund, with its own journal (2300 /
     *   treasury).
     *
     * The order status gains partially_returned / returned (string column, no
     * schema change). Shipping income is never refunded.
     */
    public function up(): void
    {
        Schema::create('sales_returns', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->restrictOnDelete();
            $table->string('order_number', 30);
            $table->string('channel', 20);
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('customer_name', 150);
            $table->date('return_date');
            $table->string('settlement', 20);
            $table->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->char('currency', 3);
            $table->decimal('total', 18, 2);
            $table->decimal('cost_total', 18, 2);
            $table->decimal('restocked_cost', 18, 2);
            $table->decimal('written_off_cost', 18, 2);
            $table->decimal('refund_due', 18, 2);
            $table->decimal('refunded_total', 18, 2)->default(0);
            $table->string('reason', 500);
            $table->uuid('operation_key')->unique();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['sales_order_id', 'id']);
            $table->index(['return_date', 'id']);
        });

        Schema::create('sales_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_return_id')->constrained('sales_returns')->restrictOnDelete();
            $table->foreignId('sales_item_id')->constrained('sales_items')->restrictOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->string('sku', 30);
            $table->string('name', 255);
            $table->string('condition', 20);
            $table->unsignedInteger('quantity');
            $table->decimal('amount', 18, 2);
            $table->decimal('unit_cost', 18, 4);
            $table->decimal('cost_total', 18, 2);
            $table->string('damage_reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['sales_return_id', 'sales_item_id', 'condition'], 'sales_return_items_line_condition_unique');
            $table->index('sales_item_id');
        });

        Schema::create('sales_refunds', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('sales_return_id')->constrained('sales_returns')->restrictOnDelete();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->date('refund_date');
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->string('notes', 500)->nullable();
            $table->uuid('operation_key')->unique();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['sales_return_id', 'id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sales_returns ADD CONSTRAINT sales_returns_amounts_valid CHECK (total > 0 AND cost_total >= 0 AND restocked_cost >= 0 AND written_off_cost >= 0 AND refund_due >= 0 AND refund_due <= total AND refunded_total >= 0 AND refunded_total <= refund_due)');
            DB::statement('ALTER TABLE sales_return_items ADD CONSTRAINT sales_return_items_amounts_valid CHECK (quantity > 0 AND amount >= 0 AND unit_cost >= 0 AND cost_total >= 0)');
            DB::statement('ALTER TABLE sales_refunds ADD CONSTRAINT sales_refunds_amount_valid CHECK (amount > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_refunds');
        Schema::dropIfExists('sales_return_items');
        Schema::dropIfExists('sales_returns');
    }
};
