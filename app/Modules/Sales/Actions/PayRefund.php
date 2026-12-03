<?php

namespace App\Modules\Sales\Actions;

use App\Modules\Finance\Actions\PostJournal;
use App\Modules\Finance\DTOs\JournalDraft;
use App\Modules\Finance\DTOs\JournalLineDraft;
use App\Modules\Finance\Queries\LedgerAccounts;
use App\Modules\Finance\Queries\TreasuryOptions;
use App\Modules\Sales\DTOs\RefundPayment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesRefund;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Services\OrderHistory;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use App\Shared\Numbering\NextNumber;
use App\Shared\Support\CalendarDate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pays (part of) the refund owed on a sales return from a treasury account
 * (owner decisions 2026-12-03, BR-RET-05): debit Refund liabilities 2300,
 * credit the treasury account. Partial refunds are allowed; the total paid never
 * exceeds the return's refund due, which is itself bounded by what the customer
 * paid for the returned goods. Repeating the same operation key returns the
 * original refund.
 *
 * Lock order: the sales order, then the return (same order as RecordSalesReturn).
 */
class PayRefund
{
    public const SOURCE_TYPE = 'sales_refund';

    public const POSTING_PURPOSE = 'refund_paid';

    public function __construct(
        private readonly TreasuryOptions $treasury,
        private readonly LedgerAccounts $ledgerAccounts,
        private readonly PostJournal $postJournal,
        private readonly NextNumber $nextNumber,
        private readonly OrderHistory $history,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(RefundPayment $payment): SalesRefund
    {
        $valid = Str::isUuid($payment->operationKey)
            && $payment->returnId > 0
            && $payment->financialAccountId > 0
            && Decimal::isValid($payment->amount, Decimal::MONEY_SCALE)
            && Decimal::of($payment->amount)->isPositive();

        if (! $valid) {
            $this->reject('invalid_refund', 'REFUND_INVALID');
        }

        try {
            return DB::transaction(function () use ($payment) {
                $existing = $this->findByOperationKey($payment->operationKey);

                if ($existing !== null) {
                    return $existing;
                }

                return $this->pay($payment);
            }, attempts: RecordCashSale::DEADLOCK_ATTEMPTS);
        } catch (UniqueConstraintViolationException $exception) {
            $existing = $this->findByOperationKey($payment->operationKey, lock: true);

            if ($existing !== null) {
                return $existing;
            }

            throw $exception;
        }
    }

    private function pay(RefundPayment $payment): SalesRefund
    {
        $orderId = SalesReturn::query()->whereKey($payment->returnId)->value('sales_order_id')
            ?? $this->reject('return_not_found', 'REFUND_RETURN_NOT_FOUND');

        $order = SalesOrder::query()->lockForUpdate()->findOrFail($orderId);
        $return = SalesReturn::query()->lockForUpdate()->findOrFail($payment->returnId);

        $amount = Decimal::of($payment->amount);

        if ($amount->isGreaterThan(Decimal::of($return->refundOutstanding()))) {
            $this->reject('amount_above_outstanding', 'REFUND_ABOVE_OUTSTANDING');
        }

        $validDate = CalendarDate::isValid($payment->refundDate)
            && $payment->refundDate <= CalendarDate::today()
            && $payment->refundDate >= $return->return_date->toDateString();

        if (! $validDate) {
            $this->reject('invalid_refund_date', 'REFUND_INVALID_DATE');
        }

        $treasuryLedgerId = $this->treasury->ledgerAccountId($payment->financialAccountId)
            ?? $this->reject('treasury_not_selectable', 'REFUND_TREASURY_NOT_SELECTABLE');

        $before = $return->auditSnapshot();
        $year = substr($payment->refundDate, 0, 4);

        $refund = new SalesRefund;
        $refund->number = $this->nextNumber->handle('sales_refund:'.$year, 'RF-'.$year.'-');
        $refund->sales_return_id = $return->id;
        $refund->sales_order_id = $order->id;
        $refund->customer_id = $return->customer_id;
        $refund->refund_date = $payment->refundDate;
        $refund->financial_account_id = $payment->financialAccountId;
        $refund->amount = Decimal::money($amount);
        $refund->notes = $payment->notes === null || trim($payment->notes) === '' ? null : mb_substr(trim($payment->notes), 0, 500);
        $refund->operation_key = $payment->operationKey;
        $refund->created_by = Auth::id();
        $refund->save();

        $line = fn (int $accountId, string $debit, string $credit) => new JournalLineDraft(
            $accountId, debit: $debit, credit: $credit, customerId: $return->customer_id, orderId: $order->id,
        );

        $refund->journal_entry_id = $this->postJournal->handle(new JournalDraft(
            sourceType: self::SOURCE_TYPE,
            sourceId: $refund->id,
            purpose: self::POSTING_PURPOSE,
            businessDate: $payment->refundDate,
            lines: [
                $line($this->ledgerAccounts->idForCode(LedgerAccounts::REFUND_LIABILITIES), $refund->amount, '0'),
                $line($treasuryLedgerId, '0', $refund->amount),
            ],
            description: __('sales::returns.journal.refund', ['number' => $refund->number, 'return' => $return->number]),
        ))->id;
        $refund->save();

        $return->refunded_total = Decimal::money(Decimal::of($return->refunded_total)->plus($amount));
        $return->save();

        $this->history->record($order, 'refund_paid', $order->status, $order->fulfillment_status, $refund->number.' — '.$return->number);
        $this->audit->handle('sales_refund.paid', $refund, after: $refund->auditSnapshot());
        $this->audit->handle('sales_return.refunded', $return, before: $before, after: $return->auditSnapshot());

        return $refund;
    }

    private function findByOperationKey(string $operationKey, bool $lock = false): ?SalesRefund
    {
        return SalesRefund::query()
            ->where('operation_key', $operationKey)
            ->when($lock, fn ($query) => $query->sharedLock())
            ->first();
    }

    private function reject(string $key, string $code): never
    {
        throw new BusinessRuleException(__('sales::returns.errors.'.$key), $code);
    }
}
