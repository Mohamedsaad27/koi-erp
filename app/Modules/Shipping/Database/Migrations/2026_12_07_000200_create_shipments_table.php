<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Shipments (Phase 4B-2): one per COD order, the whole order at once (owner
     * decisions 2026-12-03: all-or-nothing delivery or failure; an order whose
     * goods came back is closed, so it is never shipped twice).
     *
     * status: in_transit → delivered, or in_transit → failed → delivered /
     * returned. expected_cod is the amount the courier should collect (the order
     * total); settlement against it comes in Phase 5. operation_key makes a
     * repeated dispatch submit return the original shipment.
     */
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('sales_order_id')->unique()->constrained('sales_orders')->restrictOnDelete();
            $table->string('order_number', 30);
            $table->foreignId('courier_id')->constrained('couriers')->restrictOnDelete();
            $table->string('tracking_number', 100)->nullable();
            $table->string('status', 20);
            $table->decimal('expected_cod', 18, 2);
            $table->date('dispatched_on');
            $table->foreignId('dispatched_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->date('delivered_on')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->foreignId('delivered_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('failed_at')->nullable();
            $table->foreignId('failed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('failure_reason', 500)->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('operation_key', 36)->unique();
            $table->timestamps();

            $table->index(['status', 'id']);
            $table->index(['courier_id', 'status']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE shipments ADD CONSTRAINT shipments_expected_cod_positive CHECK (expected_cod > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
