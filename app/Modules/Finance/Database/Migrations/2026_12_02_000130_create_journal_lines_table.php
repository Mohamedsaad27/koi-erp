<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Journal lines (AR-LED-02, AR-LED-06). Subledger dimensions are plain columns
     * until their owning tables exist; foreign keys are added in those phases.
     */
    public function up(): void
    {
        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->restrictOnDelete();
            $table->unsignedSmallInteger('line_no');
            $table->foreignId('account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('courier_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('description', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['journal_entry_id', 'line_no']);
            $table->index(['account_id', 'journal_entry_id']);
        });

        // Row-level guard: both sides non-negative and exactly one positive.
        // Journal balance is an aggregate rule enforced transactionally in PostJournal.
        DB::statement('ALTER TABLE journal_lines ADD CONSTRAINT journal_lines_one_side_check CHECK (debit >= 0 AND credit >= 0 AND ((debit > 0 AND credit = 0) OR (credit > 0 AND debit = 0)))');
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
    }
};
