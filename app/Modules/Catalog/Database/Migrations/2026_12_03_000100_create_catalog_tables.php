<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catalog (BUSINESS_RULES.md §1, DATABASE_SCHEMA.md Catalog rows).
     * Master data is archived, never deleted; foreign keys restrict deletes.
     */
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['parent_id', 'name']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['status', 'name']);
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            // BR-CAT-01 / T01: generated, immutable and unique in the database.
            $table->string('sku', 30)->unique();
            $table->string('barcode', 50)->nullable()->unique();
            $table->string('variant_name', 150)->nullable();
            $table->decimal('retail_price', 18, 2);
            $table->decimal('wholesale_price', 18, 2);
            $table->unsignedInteger('minimum_stock')->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['product_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('brands');
    }
};
