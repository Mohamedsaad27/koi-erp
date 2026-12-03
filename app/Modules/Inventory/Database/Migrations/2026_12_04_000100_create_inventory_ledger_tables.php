<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Owned-stock ledger (Phase 3A; BUSINESS_RULES.md §3, ACCOUNTING_RULES.md §4).
     *
     * - inventory_batches: one default batch per variant + location while batch/expiry
     *   tracking is deferred (owner decision 2026-12-02). `batch_key` avoids MySQL's
     *   nullable unique-key loophole and leaves room for real lots later.
     * - stock_balances: transactional projection of movements per variant/location/batch.
     * - inventory_cost_pools: company-wide moving weighted average per variant; quantity
     *   and value are tracked separately (AR-VAL-03).
     * - stock_movements: immutable quantity/value history; operation_key makes every
     *   movement idempotent.
     */
    public function up(): void
    {
        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->string('batch_key', 60);
            $table->string('lot_number', 60)->nullable();
            $table->date('expiry_date')->nullable();
            $table->timestamps();

            $table->unique(['variant_id', 'location_id', 'batch_key']);
            $table->index(['variant_id', 'location_id', 'expiry_date']);
        });

        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('inventory_batches')->restrictOnDelete();
            $table->unsignedInteger('on_hand')->default(0);
            $table->unsignedInteger('reserved')->default(0);
            $table->timestamps();

            $table->unique(['variant_id', 'location_id', 'batch_id']);
            $table->index(['location_id', 'variant_id']);
        });

        Schema::create('inventory_cost_pools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->unique()->constrained('product_variants')->restrictOnDelete();
            $table->unsignedInteger('active_qty')->default(0);
            $table->decimal('active_value', 18, 4)->default(0);
            $table->decimal('average_cost', 18, 4)->default(0);
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('inventory_batches')->restrictOnDelete();
            $table->integer('signed_qty');
            $table->decimal('signed_value', 18, 4);
            $table->decimal('unit_cost', 18, 4);
            $table->string('movement_type', 30);
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');
            $table->string('source_reference', 50)->nullable();
            $table->string('operation_key', 150)->unique();
            $table->date('business_date');
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reason', 500)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['variant_id', 'location_id', 'business_date', 'id']);
            $table->index(['source_type', 'source_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE stock_balances ADD CONSTRAINT stock_balances_reserved_within_on_hand CHECK (reserved <= on_hand)');
            DB::statement('ALTER TABLE inventory_cost_pools ADD CONSTRAINT inventory_cost_pools_value_not_negative CHECK (active_value >= 0 AND average_cost >= 0)');
            DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_qty_not_zero CHECK (signed_qty <> 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventory_cost_pools');
        Schema::dropIfExists('stock_balances');
        Schema::dropIfExists('inventory_batches');
    }
};
