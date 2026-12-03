<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Couriers that carry COD orders (Phase 4B, owner decision 2026-12-03:
     * a simple courier list). Settlement documents come in Phase 5.
     */
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('normalized_phone', 11)->nullable();
            $table->string('notes', 500)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['status', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('couriers');
    }
};
