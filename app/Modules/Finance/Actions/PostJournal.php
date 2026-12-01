<?php

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\DTOs\JournalDraft;
use App\Modules\Finance\DTOs\JournalLineDraft;
use App\Modules\Finance\Enums\JournalStatus;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Finance\Models\JournalLine;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use App\Shared\Numbering\NextNumber;
use App\Shared\Support\CalendarDate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Public Finance boundary for writing the ledger (AR-LED-01..03).
 *
 * Posting mechanism only: it enforces double entry, idempotency and
 * immutability. Which accounts a business event debits or credits is decided
 * by the calling module from the approved posting matrix.
 *
 * Idempotency: repeating the same source + purpose + version with the same
 * lines returns the original entry; different lines are a conflict. The
 * database unique key is the backstop for concurrent retries.
 */
class PostJournal
{
    public function __construct(
        private readonly NextNumber $nextNumber,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(JournalDraft $draft, ?JournalEntry $reversalOf = null, ?string $reason = null): JournalEntry
    {
        $this->validateShape($draft);

        try {
            return DB::transaction(function () use ($draft, $reversalOf, $reason) {
                $existing = $this->findExisting($draft);

                if ($existing !== null) {
                    return $this->returnIfIdentical($existing, $draft);
                }

                $this->assertAccountsPostable($draft);

                return $this->insert($draft, $reversalOf, $reason);
            });
        } catch (UniqueConstraintViolationException) {
            // A concurrent request posted the same key first; our attempt (and its number) rolled back.
            // Locking read: inside a caller's REPEATABLE READ transaction a plain read would not see the committed row.
            $existing = $this->findExisting($draft, lock: true);

            if ($existing === null) {
                throw new BusinessRuleException(__('finance::journals.errors.conflict'), 'JOURNAL_CONFLICT');
            }

            return $this->returnIfIdentical($existing, $draft);
        }
    }

    private function validateShape(JournalDraft $draft): void
    {
        $sourceValid = $draft->sourceType !== '' && mb_strlen($draft->sourceType) <= 100
            && $draft->purpose !== '' && mb_strlen($draft->purpose) <= 50
            && $draft->sourceId > 0 && $draft->version > 0;

        if (! $sourceValid) {
            $this->reject('invalid_source', 'JOURNAL_INVALID_SOURCE');
        }

        if (! CalendarDate::isValid($draft->businessDate)) {
            $this->reject('invalid_date', 'JOURNAL_INVALID_DATE');
        }

        if (count($draft->lines) < 2) {
            $this->reject('too_few_lines', 'JOURNAL_TOO_FEW_LINES');
        }

        $debits = [];
        $credits = [];

        foreach ($draft->lines as $line) {
            if (! $line instanceof JournalLineDraft
                || ! Decimal::isValid($line->debit, Decimal::MONEY_SCALE)
                || ! Decimal::isValid($line->credit, Decimal::MONEY_SCALE)) {
                $this->reject('invalid_amount', 'JOURNAL_INVALID_AMOUNT');
            }

            $debit = Decimal::of($line->debit);
            $credit = Decimal::of($line->credit);

            $oneSidePositive = ($debit->isPositive() && $credit->isZero()) || ($credit->isPositive() && $debit->isZero());

            if (! $oneSidePositive) {
                $this->reject('one_side', 'JOURNAL_LINE_SIDES');
            }

            $debits[] = $debit;
            $credits[] = $credit;
        }

        if (! Decimal::sum($debits)->isEqualTo(Decimal::sum($credits))) {
            $this->reject('unbalanced', 'JOURNAL_UNBALANCED');
        }
    }

    private function findExisting(JournalDraft $draft, bool $lock = false): ?JournalEntry
    {
        return JournalEntry::query()
            ->where('source_type', $draft->sourceType)
            ->where('source_id', $draft->sourceId)
            ->where('posting_purpose', $draft->purpose)
            ->where('posting_version', $draft->version)
            ->when($lock, fn ($query) => $query->sharedLock())
            ->with('lines')
            ->first();
    }

    private function returnIfIdentical(JournalEntry $existing, JournalDraft $draft): JournalEntry
    {
        $stored = $existing->lines->map(fn (JournalLine $line) => [
            $line->account_id, $line->debit, $line->credit,
            $line->supplier_id, $line->courier_id, $line->customer_id, $line->order_id,
        ])->all();

        $requested = array_map(fn (JournalLineDraft $line) => [
            $line->accountId, Decimal::money($line->debit), Decimal::money($line->credit),
            $line->supplierId, $line->courierId, $line->customerId, $line->orderId,
        ], $draft->lines);

        if ($stored !== $requested || $existing->business_date->toDateString() !== $draft->businessDate) {
            throw new BusinessRuleException(__('finance::journals.errors.conflict'), 'JOURNAL_CONFLICT');
        }

        return $existing;
    }

    private function assertAccountsPostable(JournalDraft $draft): void
    {
        $ids = array_values(array_unique(array_map(fn (JournalLineDraft $line) => $line->accountId, $draft->lines)));
        sort($ids);

        // Shared locks keep the accounts from being archived until this posting commits.
        $accounts = ChartAccount::query()->whereIn('id', $ids)->orderBy('id')->sharedLock()->get()->keyBy('id');

        foreach ($ids as $id) {
            $account = $accounts->get($id);

            if ($account === null || ! $account->isPostable()) {
                $this->reject('account_not_postable', 'JOURNAL_ACCOUNT_NOT_POSTABLE');
            }
        }
    }

    private function insert(JournalDraft $draft, ?JournalEntry $reversalOf, ?string $reason): JournalEntry
    {
        $year = substr($draft->businessDate, 0, 4);

        $entry = new JournalEntry;
        $entry->number = $this->nextNumber->handle('journal_entry:'.$year, 'JE-'.$year.'-');
        $entry->source_type = $draft->sourceType;
        $entry->source_id = $draft->sourceId;
        $entry->posting_purpose = $draft->purpose;
        $entry->posting_version = $draft->version;
        $entry->business_date = $draft->businessDate;
        $entry->currency = config('koi.money.currency');
        $entry->status = JournalStatus::Posted;
        $entry->reversal_of_id = $reversalOf?->id;
        $entry->description = $draft->description !== null ? mb_substr($draft->description, 0, 500) : null;
        $entry->actor_id = Auth::id();
        $entry->posted_at = now();
        $entry->save();

        foreach ($draft->lines as $index => $draftLine) {
            $line = new JournalLine;
            $line->journal_entry_id = $entry->id;
            $line->line_no = $index + 1;
            $line->account_id = $draftLine->accountId;
            $line->debit = Decimal::money($draftLine->debit);
            $line->credit = Decimal::money($draftLine->credit);
            $line->supplier_id = $draftLine->supplierId;
            $line->courier_id = $draftLine->courierId;
            $line->customer_id = $draftLine->customerId;
            $line->order_id = $draftLine->orderId;
            $line->description = $draftLine->description !== null ? mb_substr($draftLine->description, 0, 255) : null;
            $line->save();
        }

        $this->audit->handle(
            $reversalOf ? 'journal.reversed' : 'journal.posted',
            $entry,
            after: $entry->auditSnapshot(),
            reason: $reason,
        );

        return $entry->load('lines');
    }

    private function reject(string $key, string $code): never
    {
        throw new BusinessRuleException(__('finance::journals.errors.'.$key), $code);
    }
}
