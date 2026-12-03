# Accounting Rules — Proposed Management Accounting Baseline

> **Status:** Proposed management-accounting baseline; accountant approval required before production posting.
> **Authoritative for:** ledger, chart of accounts, posting matrix, valuation, money/rounding, report metric definitions, rule IDs AR-*.
> **See also:** BUSINESS_RULES.md, DATABASE_SCHEMA.md (Finance rows), TESTING_STRATEGY.md T03–T23, T35. Index: `docs/README.md`.

Not a statutory accounting or tax opinion. Owner and accountant must approve recognition, tax, opening balances, prepayments, developer/hosting capitalization and period policies before production posting.

## 1. Ledger
- **AR-LED-01** Finance owns chart_of_accounts, journal_entries, journal_lines and financial accounts.
- **AR-LED-02** Every posted journal has at least two lines, nonnegative debit or credit on each line (exactly one positive), equal total debit and credit, EGP, business date, source type/id, posting purpose and actor.
- **AR-LED-03** Unique source/purpose/version prevents duplicate posting.
- **AR-LED-04** Drafts may be edited; posted entries and lines cannot be edited or deleted.
- **AR-LED-05** Reverse via linked opposite entry and replacement, not mutation.
- **AR-LED-06** Subledger dimensions identify supplier, courier, customer, order and expense when relevant.
- **AR-LED-07** Opening entries must balance and match verified subledgers.
- **AR-LED-08** Closed periods prohibit new postings unless authorized reopen policy exists.

## 2. Chart of accounts (seed proposal)
| Code | Account | Normal balance |
|---|---|---|
| 1100 | Cash | Debit |
| 1200 | Bank | Debit |
| 1300 | Wallet | Debit |
| 1400 | Courier receivables | Debit |
| 1450 | Customer receivables | Debit |
| 1500 | Owned inventory | Debit |
| 1510 | Inventory in transit | Debit |
| 1550 | Supplier advances / prepayments | Debit |
| 1560 | Purchase clearing | Debit or credit |
| 2100 | Supplier payables | Credit |
| 2200 | Expense/courier payables | Credit |
| 2300 | Refund liabilities | Credit |
| 3100 | Owner capital | Credit |
| 3200 | Owner drawings | Debit |
| 3300 | Opening equity / retained earnings | Credit |
| 4100 | Website sales | Credit |
| 4200 | Wholesale sales | Credit |
| 4300 | Shipping income | Credit |
| 4400 | Sales returns/allowances | Debit |
| 5000 | COGS | Debit |
| 5100 | Inventory write-offs | Debit |
| 6100 | Delivery expenses | Debit |
| 6110 | COD fees | Debit |
| 6120 | Return shipping | Debit |
| 6130 | Purchase shipping | Debit |
| 6200 | Packaging | Debit |
| 6300 | Hosting | Debit |
| 6400 | Development | Debit |
| 6500 | Marketing | Debit |
| 6900 | Other operating expenses | Debit |

Tax control accounts added only after approved tax design. No assumed VAT rate or tax exemption.

## 3. Posting matrix (illustrative, excluding tax)
| Event | Debit | Credit |
|---|---|---|
| Supplier invoice and owned receipt simultaneous | Inventory | Supplier payable |
| Pay supplier outstanding | Supplier payable | Cash/bank |
| Advance before ownership | Supplier advance | Cash/bank |
| Apply advance to payable | Supplier payable | Supplier advance |
| Ownership received before invoice | Inventory | Purchase clearing |
| Invoice matched to earlier receipt | Purchase clearing | Supplier payable |
| Invoice recognized before ownership | Purchase clearing or approved advance classification | Supplier payable |
| Receipt matched to earlier invoice | Inventory | Purchase clearing |
| Direct landed cost incurred | Inventory | Cash/payable |
| Purchase shipping paid with a cash purchase (owner decision 2026-12-04: expense, not landed cost) | Purchase shipping 6130 | Treasury (same account and journal as the invoice) |
| Dispatch owned goods | Inventory in transit | Inventory |
| Delivered COD collected by courier | Courier receivable | Website sales + shipping income |
| Delivered without confirmed collection | Customer receivable | Sales + shipping income |
| Courier later confirms collection | Courier receivable | Customer receivable |
| Recognize delivered cost | COGS | Inventory in transit |
| Wholesale cash delivery | Cash | Wholesale sales |
| Wholesale cost | COGS | Inventory or transit |
| Failed delivery received saleable | Inventory | Inventory in transit |
| Courier fee accrued | Shipping/COD expense | Courier payable |
| Courier fee deducted (already accrued) | Courier payable | Courier receivable |
| Courier fee deducted (not accrued) | Shipping/COD expense | Courier receivable |
| Courier remittance | Cash/bank | Courier receivable |
| Sales return approved | Sales returns | Refund liability or receivable |
| Refund paid | Refund liability | Cash/bank |
| Saleable return received | Inventory | COGS |
| Damage/write-off | Inventory write-off | Inventory/transit |
| General expense accrued | Expense | Expense payable |
| Expense paid | Expense payable | Cash/bank |
| Immediate expense | Expense | Cash/bank |
| Treasury transfer | Destination account | Source account |
| Capital contributed | Cash/bank | Owner capital |
| Owner withdrawal | Owner drawings | Cash/bank |

- **AR-PST-01** Purchase return: reverse payable or recognize supplier receivable/refund at agreed credit value; remove inventory at carrying cost and post approved variance if different.
- **AR-PST-02** Do not automatically reverse historical average or double reverse expense.
- **AR-PST-03** If invoice/receipt mismatch, route to reconciliation; do not force clearing to zero.
- **AR-PST-04** Partial deliveries post only delivered amounts, with deterministic discount/shipping allocation.
- **AR-PST-05** Refund liability must reflect actual refundable payment; unpaid return reduces receivable instead.
- **AR-PST-06** Damaged customer returns: restore recoverable value only and separately account for impairment under approved policy.
- **AR-PST-07** Unexplained settlement difference remains outstanding until approved resolution; never automatically expense it.

## 4. Valuation and money
- **AR-VAL-01** Proposed company-wide moving weighted average per SKU across owned saleable and transit locations, with physical batch FEFO independent of financial valuation.
- **AR-VAL-02** Incoming owned quantity Q and landed cost C: new average = (previous owned value + C)/(previous owned quantity + Q).
- **AR-VAL-03** Track quantity/value separately to avoid cumulative rounding.
- **AR-VAL-04** Internal transfer does not change total value.
- **AR-VAL-05** Dispatch snapshots carrying cost; delivery consumes that transit value.
- **AR-VAL-06** Exclude already dispatched, cost-fixed transit units from the active averaging pool to prevent later purchases changing dispatched cost; maintain transit subledger separately and reconcile aggregate owned value.
  - Open: AR-VAL-01 and AR-VAL-06 differ on whether transit units are in the active pool. See `DECISIONS.md` DC-01.
- **AR-VAL-07** Saleable returns re-enter active pool at original cost.
- **AR-VAL-08** Write-offs use applicable carrying cost.
- **AR-VAL-09** Last unit consumes residual value.
- **AR-VAL-10** Landed costs allocated using approved driver (proposed line net purchase value), deterministic residual to final eligible line.
- **AR-VAL-11** Late landed costs require approved allocation between remaining stock and already sold cost; do not silently rewrite history.

- **AR-VAL-12** Use DECIMAL(18,4) for unit cost and intermediate persisted amounts; posted EGP journal totals DECIMAL(18,2).
- **AR-VAL-13** Use decimal strings/BCMath or vetted equivalent; no PHP float or JS totals as authority.
- **AR-VAL-14** Proposed half-up rounding to two decimals at document line/posting boundary; allocate rounding residual deterministically and reconcile inventory valuation to ledger.
- **AR-VAL-15** Verify PHP extension availability.
- **AR-VAL-16** Store policy version when useful.

## 5. Reporting definitions
- **AR-REP-01** Net sales = product sales less returns/discounts (avoid subtracting discounts already netted).
- **AR-REP-02** Total revenue includes shipping income.
- **AR-REP-03** Gross profit = revenue minus COGS.
- **AR-REP-04** Order contribution = order revenue minus COGS and attributable shipping/COD/packaging/marketing costs, net of returns.
- **AR-REP-05** Net profit before tax = total revenue minus COGS and all recognized expenses once.
- **AR-REP-06** Cash balance = posted treasury balance, not profit.
- **AR-REP-07** COD outstanding = courier receivable less approved offsets/remittances.
- **AR-REP-08** Supplier outstanding = supplier payable net of applied payments/credits; advances separate.
- **AR-REP-09** Inventory value = owned active + transit + recoverable quarantine value, not supplier offers.
- **AR-REP-10** P&L uses posting business date; balance sheet as-of date; cash flow uses actual treasury movements excluding internal transfers on consolidated view.

## 6. Worked example
Buy 10 units at 80 EGP on account (inventory 800, payable 800). Dispatch 2 (transit 160); deliver for product 300 plus shipping 50 collected by courier (receivable 350, revenue 350, COGS 160). Courier deducts fee 65 and remits 285 (receivable zero). Order contribution before other direct costs = 125. Pay supplier 800 and hosting 20; net profit before tax = 105; remaining inventory 640. Treasury change = -535, requiring sufficient opening cash or capital. Test every posting and reconcile.
