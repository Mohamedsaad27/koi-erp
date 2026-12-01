<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Customers: individuals (website buyers) and pharmacies (wholesale).
     * normalized_phone is unique when present (Phase 2 decision 13); MySQL
     * allows several NULLs.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('name', 200);
            $table->string('normalized_phone', 11)->nullable()->unique();
            $table->string('address', 500)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['type', 'status', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
