<?php

namespace App\Modules\Inventory\Enums;

enum MovementType: string
{
    /** Owned goods received into a KOI location (cash purchase). */
    case PurchaseReceipt = 'purchase_receipt';

    /** Exact undo of a purchase receipt (purchase cancellation). */
    case PurchaseReversal = 'purchase_reversal';

    /** Owned goods leaving the warehouse on a sale, at the moving average (cash sale). */
    case SaleIssue = 'sale_issue';

    /** Exact undo of a sale issue at its own cost (sale cancellation). */
    case SaleIssueReversal = 'sale_issue_reversal';

    /** COD dispatch: owned goods leave the warehouse at the moving average. */
    case DispatchOut = 'dispatch_out';

    /** COD dispatch: the same goods enter the transit location at the cost they left with. */
    case DispatchIn = 'dispatch_in';

    /** COD delivery: transit goods leave to the customer at their dispatch cost (COGS). */
    case DeliveryIssue = 'delivery_issue';

    /** Failed delivery received back: the goods leave transit at their dispatch cost. */
    case ReturnOut = 'return_out';

    /** Failed delivery received back: the goods re-enter the warehouse at their dispatch cost. */
    case ReturnIn = 'return_in';

    /** Saleable customer return: the goods re-enter the warehouse at their original sale cost (AR-VAL-07). */
    case SalesReturnRestock = 'sales_return_restock';

    /** Damaged customer return: the goods enter the returns location at their original sale cost. */
    case SalesReturnDamagedIn = 'sales_return_damaged_in';

    /** Damaged customer return written off at once from the returns location (Inventory write-offs 5100). */
    case SalesReturnWriteOff = 'sales_return_write_off';

    public function label(): string
    {
        return __('inventory::stock.movement_types.'.$this->value);
    }

    /**
     * Negative movements that do not take stock out of the active averaging pool
     * and therefore never fix cost history: exact receipt reversals, and transit
     * goods leaving at the cost fixed at dispatch (delivery, receipt back), and
     * damaged returns written off from the returns location (never in the pool). Every
     * other negative movement (sale issue, dispatch out) takes stock out at the
     * moving average: an exact receipt reversal or a backdated receipt after it
     * would rewrite cost already consumed.
     *
     * @return list<string>
     */
    public static function nonOutflowValues(): array
    {
        return [
            self::PurchaseReceipt->value,
            self::PurchaseReversal->value,
            self::DeliveryIssue->value,
            self::ReturnOut->value,
            self::SalesReturnWriteOff->value,
        ];
    }

    /**
     * Positive movements that do not enter the active averaging pool: goods
     * moving into transit at a fixed cost, and damaged returns entering the
     * returns location only to be written off. They never make an older-dated issue
     * use an average that includes goods it could not have sold.
     *
     * @return list<string>
     */
    public static function nonPoolInflowValues(): array
    {
        return [self::DispatchIn->value, self::SalesReturnDamagedIn->value];
    }
}
