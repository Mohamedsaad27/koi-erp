<?php

namespace App\Modules\Finance\Queries;

use App\Modules\Finance\Models\ChartAccount;
use LogicException;

/**
 * Public Finance boundary: resolves a chart-of-accounts code from the posting
 * matrix (ACCOUNTING_RULES.md §2–§3) to its ledger account id. Whether the
 * account may receive postings is enforced by PostJournal.
 */
class LedgerAccounts
{
    /** Courier receivables: COD collected by couriers (ACCOUNTING_RULES.md §2). */
    public const COURIER_RECEIVABLE = '1400';

    /** Owned inventory (ACCOUNTING_RULES.md §2). */
    public const OWNED_INVENTORY = '1500';

    /** Inventory in transit: dispatched, not yet delivered (ACCOUNTING_RULES.md §2). */
    public const INVENTORY_IN_TRANSIT = '1510';

    /** Refund liabilities: refunds owed to customers (ACCOUNTING_RULES.md §2). */
    public const REFUND_LIABILITIES = '2300';

    /** Website (COD) sales revenue (ACCOUNTING_RULES.md §2). */
    public const WEBSITE_SALES = '4100';

    /** Wholesale sales revenue (ACCOUNTING_RULES.md §2). */
    public const WHOLESALE_SALES = '4200';

    /** Shipping income charged to customers (ACCOUNTING_RULES.md §2). */
    public const SHIPPING_INCOME = '4300';

    /** Sales returns and allowances (ACCOUNTING_RULES.md §2). */
    public const SALES_RETURNS = '4400';

    /** Cost of goods sold (ACCOUNTING_RULES.md §2). */
    public const COST_OF_GOODS_SOLD = '5000';

    /** Inventory write-offs: damaged returns and other losses (ACCOUNTING_RULES.md §2). */
    public const INVENTORY_WRITE_OFFS = '5100';

    /** Purchase shipping: transport of supplier purchases, never item cost (owner decision 2026-12-04). */
    public const PURCHASE_SHIPPING = '6130';

    public function idForCode(string $code): int
    {
        $id = ChartAccount::query()->where('code', $code)->value('id');

        if ($id === null) {
            throw new LogicException("Chart account {$code} is not seeded.");
        }

        return (int) $id;
    }
}
