<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Suppliers and their indicative offers (BR-CAT-02). An offer is quoted price
     * and availability only: never owned stock, never an asset.
     */
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('phone', 30)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['status', 'name']);
        });

        Schema::create('supplier_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->string('supplier_sku', 50)->nullable();
            // Owner-only commercial data; null until the owner records a quote.
            $table->decimal('quoted_cost', 18, 4)->nullable();
            $table->unsignedInteger('indicative_qty')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['supplier_id', 'variant_id']);
            $table->index('variant_id');
        });

        Schema::create('supplier_price_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_product_id')->constrained('supplier_products')->restrictOnDelete();
            $table->decimal('cost', 18, 4);
            $table->timestamp('effective_at');
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['supplier_product_id', 'effective_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_price_history');
        Schema::dropIfExists('supplier_products');
        Schema::dropIfExists('suppliers');
    }
};
