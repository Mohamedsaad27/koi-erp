<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stock reservations for confirmed COD orders (Phase 4B, BR-INV-05/06/12).
     * A reservation holds free units of one variant for one source document; it
     * is released once (cancellation) or consumed once (dispatch). It is not an
     * asset movement: stock_balances.reserved is its projection.
     *
     * One row per source line ever: (source_type, source_id, variant_id) is
     * unique, so a retried confirmation can never hold the units twice.
     */
    public function up(): void
    {
        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('inventory_batches')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');
            $table->string('source_reference', 50)->nullable();
            $table->string('status', 20);
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('release_reason', 500)->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->unique(['source_type', 'source_id', 'variant_id']);
            $table->index(['variant_id', 'location_id', 'status']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE stock_reservations ADD CONSTRAINT stock_reservations_qty_positive CHECK (quantity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reservations');
    }
};
