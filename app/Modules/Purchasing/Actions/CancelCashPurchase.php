<?php

namespace App\Modules\Purchasing\Actions;

use App\Modules\Finance\Actions\ReverseJournal;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Inventory\Actions\ReverseOwnedReceipt;
use App\Modules\Purchasing\Enums\PurchaseInvoiceStatus;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Support\CalendarDate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Owner-only correction of a posted cash purchase (owner decision 2026-12-02):
 * removes its stock at the invoice's own value (Inventory ReverseOwnedReceipt,
 * which refuses once any of its variants left stock afterwards), reverses its
 * journal and marks it cancelled, in one transaction. The original invoice,
 * lines, movements and journal stay untouched; the correct invoice is entered anew.
 */
class CancelCashPurchase
{
    public function __construct(
        private readonly ReverseOwnedReceipt $reverseReceipt,
        private readonly ReverseJournal $reverseJournal,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(PurchaseInvoice $invoice, string $reason): PurchaseInvoice
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new BusinessRuleException(__('purchasing::invoices.errors.reason_required'), 'PURCHASE_REASON_REQUIRED');
        }

        return DB::transaction(function () use ($invoice, $reason) {
            $invoice = PurchaseInvoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if (! $invoice->isPosted()) {
                throw new BusinessRuleException(__('purchasing::invoices.errors.not_posted'), 'PURCHASE_NOT_POSTED');
            }

            $before = $invoice->auditSnapshot();
            $today = CalendarDate::today();

            $this->reverseReceipt->handle(RecordCashPurchase::SOURCE_TYPE, $invoice->id, $today, $reason);

            $reversal = $this->reverseJournal->handle(JournalEntry::query()->findOrFail($invoice->journal_entry_id), $today, $reason);

            $invoice->status = PurchaseInvoiceStatus::Cancelled;
            $invoice->cancelled_at = now();
            $invoice->cancelled_by = Auth::id();
            $invoice->cancellation_reason = mb_substr($reason, 0, 500);
            $invoice->cancellation_journal_id = $reversal->id;
            $invoice->save();

            $this->audit->handle('purchase_invoice.cancelled', $invoice, before: $before, after: $invoice->auditSnapshot(), reason: $reason);

            return $invoice;
        }, attempts: RecordCashPurchase::DEADLOCK_ATTEMPTS);
    }
}
