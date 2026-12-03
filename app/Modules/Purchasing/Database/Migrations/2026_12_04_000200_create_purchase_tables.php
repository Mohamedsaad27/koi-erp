<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cash purchase invoices (Phase 3B, owner decision 2026-12-02): invoice, receipt
     * into the KOI warehouse and full cash payment are one posted document.
     *
     * The supplier reference is unique per supplier among posted invoices only
     * (generated `active_reference`), so a cancelled invoice can be re-entered
     * correctly under the same supplier reference.
     */
    public function up(): void
    {
        Schema::create('purchase_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->string('supplier_reference', 50);
            $table->date('invoice_date');
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->char('currency', 3);
            $table->decimal('total', 18, 2);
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
            $table->string('active_reference', 50)->nullable()->storedAs("case when status = 'posted' then supplier_reference end");
            $table->timestamps();

            $table->unique(['supplier_id', 'active_reference'], 'purchase_invoices_supplier_reference_unique');
            $table->index(['supplier_id', 'invoice_date']);
            $table->index(['status', 'invoice_date']);
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_invoice_id')->constrained('purchase_invoices')->restrictOnDelete();
            $table->unsignedSmallInteger('line_no');
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 18, 2);
            $table->decimal('discount', 18, 2)->default(0);
            $table->decimal('line_total', 18, 2);
            $table->decimal('unit_cost', 18, 4);
            $table->timestamps();

            $table->unique(['purchase_invoice_id', 'line_no']);
            $table->unique(['purchase_invoice_id', 'variant_id']);
            $table->index('variant_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE purchase_invoices ADD CONSTRAINT purchase_invoices_total_positive CHECK (total > 0)');
            DB::statement('ALTER TABLE purchase_items ADD CONSTRAINT purchase_items_amounts_valid CHECK (quantity > 0 AND unit_price > 0 AND discount >= 0 AND line_total > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchase_invoices');
    }
};
