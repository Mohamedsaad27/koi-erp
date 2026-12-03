<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Finance\Actions\ReverseJournal;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Inventory\Actions\ReverseStockIssue;
use App\Modules\Sales\Enums\SalesOrderStatus;
use App\Modules\Sales\Models\SalesOrder;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Support\CalendarDate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a wholesale cash sale entered in error (owner decision 2026-12-03): the
 * goods return to the warehouse at the cost they left with (Inventory
 * ReverseStockIssue), the sale journal is reversed (the cash leaves the treasury
 * account again) and the order is marked cancelled, in one transaction. The
 * original order, lines, movements and journal stay untouched; the correct sale
 * is entered anew. A sale with any return is never cancelled (Phase 4C).
 */
class CancelCashSale
{
    public function __construct(
        private readonly ReverseStockIssue $reverseIssue,
        private readonly ReverseJournal $reverseJournal,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(SalesOrder $order, string $reason): SalesOrder
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new BusinessRuleException(__('sales::wholesale.errors.reason_required'), 'SALE_REASON_REQUIRED');
        }

        return DB::transaction(function () use ($order, $reason) {
            $order = SalesOrder::query()->lockForUpdate()->findOrFail($order->id);

            // Cancelling reverses every unit the sale issued; returned units would come back twice.
            if ($order->returns()->exists()) {
                throw new BusinessRuleException(__('sales::wholesale.errors.has_returns'), 'SALE_HAS_RETURNS');
            }

            if (! $order->isCompleted()) {
                throw new BusinessRuleException(__('sales::wholesale.errors.not_completed'), 'SALE_NOT_COMPLETED');
            }

            $before = $order->auditSnapshot();
            $today = CalendarDate::today();

            $this->reverseIssue->handle(RecordCashSale::SOURCE_TYPE, $order->id, $today, $reason);

            $reversal = $this->reverseJournal->handle(JournalEntry::query()->findOrFail($order->journal_entry_id), $today, $reason);

            $order->status = SalesOrderStatus::Cancelled;
            $order->cancelled_at = now();
            $order->cancelled_by = Auth::id();
            $order->cancellation_reason = mb_substr($reason, 0, 500);
            $order->cancellation_journal_id = $reversal->id;
            $order->save();

            $this->audit->handle('sales_order.cancelled', $order, before: $before, after: $order->auditSnapshot(), reason: $reason);

            return $order;
        }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
    }
}
