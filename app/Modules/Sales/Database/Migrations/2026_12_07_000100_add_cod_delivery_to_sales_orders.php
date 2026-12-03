<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * COD dispatch and delivery outcome (Phase 4B-2, owner decisions 2026-12-03).
     *
     * - courier_id / courier_name: snapshot handed over by Shipping at dispatch.
     *   No foreign key: Sales must not depend on the Shipping module.
     * - dispatched_on: business date the goods left the warehouse; delivery
     *   cannot be dated before it.
     * - dispatch_journal_id: transit posting (1510 / 1500). The delivery journal
     *   (revenue and COGS) uses the existing journal_entry_id; return_journal_id
     *   is the posting when a failed delivery is received back (1500 / 1510).
     */
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('courier_id')->nullable()->after('location_id');
            $table->string('courier_name', 150)->nullable()->after('courier_id');
            $table->date('dispatched_on')->nullable()->after('courier_name');
            $table->foreignId('dispatch_journal_id')->nullable()->unique()->after('journal_entry_id')->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('return_journal_id')->nullable()->unique()->after('dispatch_journal_id')->constrained('journal_entries')->restrictOnDelete();

            $table->index(['courier_id', 'fulfillment_status']);
        });
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropIndex(['courier_id', 'fulfillment_status']);
            $table->dropConstrainedForeignId('return_journal_id');
            $table->dropConstrainedForeignId('dispatch_journal_id');
            $table->dropColumn(['courier_id', 'courier_name', 'dispatched_on']);
        });
    }
};
