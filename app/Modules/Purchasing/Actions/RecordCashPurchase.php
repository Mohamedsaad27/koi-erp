<?php

namespace App\Modules\Purchasing\Actions;

use App\Modules\Catalog\Queries\FindVariant;
use App\Modules\Finance\Actions\PostJournal;
use App\Modules\Finance\DTOs\JournalDraft;
use App\Modules\Finance\DTOs\JournalLineDraft;
use App\Modules\Finance\Queries\LedgerAccounts;
use App\Modules\Finance\Queries\TreasuryOptions;
use App\Modules\Inventory\Actions\ReceiveOwnedStock;
use App\Modules\Inventory\DTOs\StockReceipt;
use App\Modules\Inventory\DTOs\StockReceiptLine;
use App\Modules\Purchasing\DTOs\CashPurchase;
use App\Modules\Purchasing\DTOs\CashPurchaseLine;
use App\Modules\Purchasing\Enums\PurchaseInvoiceStatus;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Models\PurchaseItem;
use App\Modules\Suppliers\Queries\SupplierOptions;
use App\Shared\Audit\RecordAudit;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Money\Decimal;
use App\Shared\Numbering\NextNumber;
use App\Shared\Support\CalendarDate;
use Brick\Math\BigDecimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Records a cash purchase (owner decision 2026-12-02): the supplier invoice, the
 * receipt of its goods into the KOI warehouse and its full cash payment, in one
 * transaction.
 *
 * Totals are computed here from quantities, prices and discounts; nothing from
 * the client is trusted. Stock enters through Inventory's ReceiveOwnedStock at the
 * exact line totals, and Finance posts: debit Owned inventory (1500), credit the
 * treasury account's own ledger account, supplier dimension on every line.
 * An optional shipping cost (owner decision 2026-12-04) is a separate expense,
 * never item cost: debit Purchase shipping (6130), paid from the same treasury
 * account, in the same journal.
 * Repeating the same operation key returns the original invoice.
 */
class RecordCashPurchase
{
    public const SOURCE_TYPE = 'purchase_invoice';

    public const POSTING_PURPOSE = 'cash_purchase';

    /** Bounded retries when MySQL picks this transaction as a deadlock victim. */
    public const DEADLOCK_ATTEMPTS = 3;

    public function __construct(
        private readonly SupplierOptions $suppliers,
        private readonly FindVariant $variants,
        private readonly TreasuryOptions $treasury,
        private readonly LedgerAccounts $ledgerAccounts,
        private readonly ReceiveOwnedStock $receiveStock,
        private readonly PostJournal $postJournal,
        private readonly NextNumber $nextNumber,
        private readonly RecordAudit $audit,
    ) {}

    public function handle(CashPurchase $purchase): PurchaseInvoice
    {
        $lines = $this->priceLines($purchase);

        try {
            return DB::transaction(function () use ($purchase, $lines) {
                $existing = $this->findByOperationKey($purchase->operationKey);

                if ($existing !== null) {
                    return $existing;
                }

                return $this->record($purchase, $lines);
            }, attempts: self::DEADLOCK_ATTEMPTS);
        } catch (UniqueConstraintViolationException) {
            // A concurrent submit of the same form won the race; otherwise the supplier reference was taken.
            $existing = $this->findByOperationKey($purchase->operationKey, lock: true);

            if ($existing !== null) {
                return $existing;
            }

            $this->reject('duplicate_reference', 'PURCHASE_DUPLICATE_REFERENCE');
        }
    }

    /**
     * @param  list<array{line: CashPurchaseLine, total: BigDecimal}>  $lines
     */
    private function record(CashPurchase $purchase, array $lines): PurchaseInvoice
    {
        if (! $this->suppliers->isSelectable($purchase->supplierId)) {
            $this->reject('supplier_not_selectable', 'PURCHASE_SUPPLIER_NOT_SELECTABLE');
        }

        if ($this->referenceTaken($purchase->supplierId, $purchase->supplierReference)) {
            $this->reject('duplicate_reference', 'PURCHASE_DUPLICATE_REFERENCE');
        }

        $treasuryLedgerId = $this->treasury->ledgerAccountId($purchase->financialAccountId);

        if ($treasuryLedgerId === null) {
            $this->reject('treasury_not_selectable', 'PURCHASE_TREASURY_NOT_SELECTABLE');
        }

        $variants = $this->variants->selectableBySkus(array_map(fn (array $row) => $row['line']->sku, $lines));
        $total = Decimal::sum(array_map(fn (array $row) => $row['total'], $lines));
        $shippingCost = Decimal::money($purchase->shippingCost);
        $year = substr($purchase->invoiceDate, 0, 4);

        $invoice = new PurchaseInvoice;
        $invoice->number = $this->nextNumber->handle('purchase_invoice:'.$year, 'PI-'.$year.'-');
        $invoice->supplier_id = $purchase->supplierId;
        $invoice->supplier_reference = $purchase->supplierReference;
        $invoice->invoice_date = $purchase->invoiceDate;
        $invoice->financial_account_id = $purchase->financialAccountId;
        $invoice->location_id = $purchase->locationId;
        $invoice->currency = config('koi.money.currency');
        $invoice->total = Decimal::money($total);
        $invoice->shipping_cost = $shippingCost;
        $invoice->status = PurchaseInvoiceStatus::Posted;
        $invoice->notes = $purchase->notes;
        $invoice->operation_key = $purchase->operationKey;
        $invoice->created_by = Auth::id();
        $invoice->posted_at = now();
        $invoice->save();

        $receiptLines = [];

        foreach ($lines as $index => $row) {
            $variant = $variants[mb_strtoupper(trim($row['line']->sku))] ?? null;

            if ($variant === null) {
                $this->reject('variant_not_selectable', 'PURCHASE_VARIANT_NOT_SELECTABLE');
            }

            $item = new PurchaseItem;
            $item->purchase_invoice_id = $invoice->id;
            $item->line_no = $index + 1;
            $item->variant_id = $variant['id'];
            $item->quantity = $row['line']->quantity;
            $item->unit_price = Decimal::money($row['line']->unitPrice);
            $item->discount = Decimal::money($row['line']->discount);
            $item->line_total = Decimal::money($row['total']);
            $item->unit_cost = Decimal::cost($row['total']->dividedBy($row['line']->quantity, Decimal::COST_SCALE, Decimal::rounding()));
            $item->save();

            $receiptLines[] = new StockReceiptLine($variant['id'], $item->quantity, $item->line_total);
        }

        $this->receiveStock->handle(new StockReceipt(
            locationId: $purchase->locationId,
            sourceType: self::SOURCE_TYPE,
            sourceId: $invoice->id,
            sourceReference: $invoice->number,
            businessDate: $purchase->invoiceDate,
            lines: $receiptLines,
        ));

        $journalLines = [
            new JournalLineDraft($this->ledgerAccounts->idForCode(LedgerAccounts::OWNED_INVENTORY), debit: $invoice->total, supplierId: $purchase->supplierId),
        ];

        if (Decimal::of($shippingCost)->isPositive()) {
            $journalLines[] = new JournalLineDraft($this->ledgerAccounts->idForCode(LedgerAccounts::PURCHASE_SHIPPING), debit: $shippingCost, supplierId: $purchase->supplierId);
        }

        $journalLines[] = new JournalLineDraft($treasuryLedgerId, credit: $invoice->paidTotal(), supplierId: $purchase->supplierId);

        $journal = $this->postJournal->handle(new JournalDraft(
            sourceType: self::SOURCE_TYPE,
            sourceId: $invoice->id,
            purpose: self::POSTING_PURPOSE,
            businessDate: $purchase->invoiceDate,
            lines: $journalLines,
            description: __('purchasing::invoices.journal_description', ['number' => $invoice->number]),
        ));

        $invoice->journal_entry_id = $journal->id;
        $invoice->save();

        $this->audit->handle('purchase_invoice.posted', $invoice, after: $invoice->auditSnapshot() + ['lines' => count($lines)]);

        return $invoice;
    }

    /**
     * Server-side line pricing: total = quantity × unit price − discount, exact to
     * two decimals (prices and discounts carry at most two decimals).
     *
     * @return list<array{line: CashPurchaseLine, total: BigDecimal}>
     */
    private function priceLines(CashPurchase $purchase): array
    {
        $validHeader = Str::isUuid($purchase->operationKey)
            && $purchase->supplierId > 0
            && trim($purchase->supplierReference) !== '' && mb_strlen($purchase->supplierReference) <= 50
            && $purchase->financialAccountId > 0
            && $purchase->locationId > 0
            && $purchase->lines !== [];

        if (! $validHeader) {
            $this->reject('invalid_invoice', 'PURCHASE_INVALID_INVOICE');
        }

        if (! Decimal::isValid($purchase->shippingCost, Decimal::MONEY_SCALE) || Decimal::of($purchase->shippingCost)->isNegative()) {
            $this->reject('invalid_shipping_cost', 'PURCHASE_INVALID_SHIPPING_COST');
        }

        if (! CalendarDate::isValid($purchase->invoiceDate) || $purchase->invoiceDate > CalendarDate::today()) {
            $this->reject('invalid_date', 'PURCHASE_INVALID_DATE');
        }

        $priced = [];
        $skus = [];

        foreach ($purchase->lines as $line) {
            $valid = $line instanceof CashPurchaseLine
                && $line->quantity > 0
                && Decimal::isValid($line->unitPrice, Decimal::MONEY_SCALE)
                && Decimal::isValid($line->discount, Decimal::MONEY_SCALE);

            if (! $valid) {
                $this->reject('invalid_line', 'PURCHASE_INVALID_LINE');
            }

            $unitPrice = Decimal::of($line->unitPrice);
            $discount = Decimal::of($line->discount);
            $total = $unitPrice->multipliedBy($line->quantity)->minus($discount);

            if (! $unitPrice->isPositive() || $discount->isNegative() || ! $total->isPositive()) {
                $this->reject('invalid_line', 'PURCHASE_INVALID_LINE');
            }

            $skus[] = mb_strtoupper(trim($line->sku));
            $priced[] = ['line' => $line, 'total' => $total];
        }

        if (count($skus) !== count(array_unique($skus))) {
            $this->reject('duplicate_variant', 'PURCHASE_DUPLICATE_VARIANT');
        }

        return $priced;
    }

    private function referenceTaken(int $supplierId, string $reference): bool
    {
        return PurchaseInvoice::query()
            ->where('supplier_id', $supplierId)
            ->where('supplier_reference', $reference)
            ->where('status', PurchaseInvoiceStatus::Posted->value)
            ->exists();
    }

    private function findByOperationKey(string $operationKey, bool $lock = false): ?PurchaseInvoice
    {
        return PurchaseInvoice::query()
            ->where('operation_key', $operationKey)
            ->when($lock, fn ($query) => $query->sharedLock())
            ->first();
    }

    private function reject(string $key, string $code): never
    {
        throw new BusinessRuleException(__('purchasing::invoices.errors.'.$key), $code);
    }
}
