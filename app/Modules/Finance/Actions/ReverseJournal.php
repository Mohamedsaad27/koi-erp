<?php

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\DTOs\JournalDraft;
use App\Modules\Finance\DTOs\JournalLineDraft;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Finance\Models\JournalLine;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/**
 * Corrects a posted journal with a linked opposite entry (AR-LED-05).
 * The original is never touched. Each journal is reversed at most once
 * (unique reversal_of_id); a reversal itself is not reversed — post a
 * replacement entry instead.
 */
class ReverseJournal
{
    public const SOURCE_TYPE = 'journal_entry';

    public const PURPOSE = 'reversal';

    public function __construct(private readonly PostJournal $postJournal) {}

    public function handle(JournalEntry $original, string $businessDate, string $reason): JournalEntry
    {
        if (trim($reason) === '') {
            throw new BusinessRuleException(__('finance::journals.errors.reason_required'), 'JOURNAL_REASON_REQUIRED');
        }

        return DB::transaction(function () use ($original, $businessDate, $reason) {
            $original = JournalEntry::query()->with('lines')->lockForUpdate()->findOrFail($original->id);

            if (! $original->isPosted()) {
                throw new BusinessRuleException(__('finance::journals.errors.not_posted'), 'JOURNAL_NOT_POSTED');
            }

            if ($original->isReversal()) {
                throw new BusinessRuleException(__('finance::journals.errors.reverse_reversal'), 'JOURNAL_REVERSE_REVERSAL');
            }

            if (JournalEntry::query()->where('reversal_of_id', $original->id)->exists()) {
                throw new BusinessRuleException(__('finance::journals.errors.already_reversed'), 'JOURNAL_ALREADY_REVERSED');
            }

            $lines = $original->lines->map(fn (JournalLine $line) => new JournalLineDraft(
                accountId: $line->account_id,
                debit: $line->credit,
                credit: $line->debit,
                description: $line->description,
                supplierId: $line->supplier_id,
                courierId: $line->courier_id,
                customerId: $line->customer_id,
                orderId: $line->order_id,
            ))->values()->all();

            return $this->postJournal->handle(
                new JournalDraft(
                    sourceType: self::SOURCE_TYPE,
                    sourceId: $original->id,
                    purpose: self::PURPOSE,
                    businessDate: $businessDate,
                    lines: $lines,
                    description: __('finance::journals.reversal_description', ['number' => $original->number]),
                ),
                reversalOf: $original,
                reason: $reason,
            );
        });
    }
}
