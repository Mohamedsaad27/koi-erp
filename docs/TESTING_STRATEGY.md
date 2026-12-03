# Testing Strategy and Acceptance Criteria

> **Status:** Proposed.
> **Authoritative for:** test approach, acceptance scenarios T01–T35, UAT.
> **See also:** PRD.md (capability IDs), ACCOUNTING_RULES.md §6 (worked example). Index: `docs/README.md`.

Use one agreed Pest or PHPUnit style; real MySQL integration tests for locking, constraints, decimals and concurrency (SQLite is not sufficient for those). Factory states deterministic and valid; isolated test DB; no production credentials or destructive scripts. Test authorization, validation, state, ledger effects, error paths and retry behavior, not just HTTP status. Run formatter and relevant tests; report actual pass/fail, skipped tests and environment.

| ID | Scenario | Expected result |
|---|---|---|
| T01 | Same SKU added twice | DB uniqueness rejects duplicate |
| T02 | Supplier availability 100, KOI owns 0 | Owned valuation and saleable owned stock zero |
| T03 | Invoice before ownership | Not applicable while purchases are cash-and-carry (2026-12-02) |
| T04 | Repeat cash purchase submission (same operation key) | One invoice, stock and journal posted once |
| T05 | Same supplier invoice reference | Rejected duplicate; other supplier allowed |
| T06 | Buy 100@80 then 50@100, no sales | 150 units, 13000 value, average about 86.6667 |
| T07 | Concurrent reservation of last unit | One succeeds, no negative availability |
| T08 | Failure after stock update before journal post | All changes roll back |
| T09 | Confirm then cancel order twice | Reservation released exactly once |
| T10 | Dispatch and failed delivery | Transit asset retained until inspection; no sales revenue |
| T11 | COD delivery 300+50, COGS 160 | Revenue 350, receivable 350, COGS 160 once |
| T12 | Courier deducts 65 and remits 285 | Receivable zero, cash +285, fee once, no new revenue |
| T13 | Partial settlement / shortage | Outstanding remains; cannot overallocate |
| T14 | Fee already accrued then deducted | Payable clears, expense not duplicated |
| T15 | Wholesale cash sale | Revenue and cash recognized correctly, stock reduced |
| T16 | Partial split delivery | Only delivered quantities and cost recognized |
| T17 | Saleable partial return after new purchase | Original cost restored; refund bounded (automated: `tests/Feature/Sales/SalesReturnTest.php`, 4C) |
| T18 | Expired/quarantined batch allocation | Rejected; FEFO selects eligible batch |
| T19 | Internal stock transfer | Quantity moves; total value unchanged |
| T20 | Expense paid after accrual | Payable clears, expense once |
| T21 | Treasury transfer and capital/drawings | No P&L impact |
| T22 | Posted journal edit/delete attempt | Rejected; linked reversal permitted |
| T23 | Unbalanced journal | Posting rejected, no side effects |
| T24 | Duplicate webhook same payload | Original result returned, one order |
| T25 | Same event ID changed payload | Conflict, no duplicate write |
| T26 | Invalid signature/stale timestamp | Rejected before processing |
| T27 | Unknown SKU or totals mismatch | Review state, no partial posting |
| T28 | Unauthorized finance/attachment access | Denied at server despite direct URL |
| T29 | Arabic RTL desktop/mobile and print | No English labels, Almarai, usable layout |
| T30 | Backup and restoration | DB and attachments restored and reconciled |
| T31 | Backdated cost-affecting receipt | Block or approved explicit adjustment |
| T32 | Closed period posting | Rejected if period controls enabled |
| T33 | Outbox retry after website failure | Same event key, no duplicate business effect |
| T34 | Opening balance import | Ledger and subledgers reconcile |
| T35 | Reports for worked example | P&L 105, inventory 640, COD zero, treasury change -535 |

## UAT
Owner tests purchase, ownership at supplier, website order, wholesale cash sale, failed delivery, return, courier reconciliation, expense, supplier payment, reports and permissions with sample data. Accountant verifies posting matrix, opening balances and tax policy. Compare stock quantities/values and journal reports after each workflow. Record test ID, environment, input, expected/actual result, evidence and signoff. No claim of readiness while critical failures remain.
