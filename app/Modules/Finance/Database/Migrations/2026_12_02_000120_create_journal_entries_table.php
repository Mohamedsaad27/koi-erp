<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Journal headers (ACCOUNTING_RULES.md AR-LED-01..05). Posted rows are immutable;
     * corrections are linked reversals.
     */
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');
            $table->string('posting_purpose', 50);
            $table->unsignedInteger('posting_version')->default(1);
            $table->date('business_date');
            $table->char('currency', 3);
            $table->string('status', 20);
            $table->foreignId('reversal_of_id')->nullable()->unique()->constrained('journal_entries')->restrictOnDelete();
            $table->string('description', 500)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            // AR-LED-03: one posting per source + purpose + version.
            $table->unique(['source_type', 'source_id', 'posting_purpose', 'posting_version'], 'journal_entries_source_unique');
            $table->index(['status', 'business_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};
