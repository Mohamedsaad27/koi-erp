# Development Roadmap

> **Status:** Proposed; no calendar commitment.
> **Authoritative for:** phase order, exit gates, phase prompt template, launch checklist.
> **See also:** PRD.md, DECISIONS.md, TESTING_STRATEGY.md. Index: `docs/README.md`.

Each phase is a tested vertical slice; no calendar commitment. Do not start all modules at once. Resolve relevant decisions before irreversible implementation. Finance and stock foundations precede posting workflows, even if reports come later.

| Phase | Scope | Exit gate |
|---|---|---|
| 0 | Inspect website/repo, confirm versions, ownership, tax and accounting decisions; six-screen UI prototype | Agreed decisions and scope, representative UI patterns |
| 1 | Laravel/MySQL setup, module providers, staff auth, Arabic shell, audit, test/CI foundation | Fresh install, Arabic login, unauthorized access denied |
| 2 | 2A: decimal and journal posting primitives, chart of accounts, treasury accounts. 2B: catalog, suppliers, customers, locations | Unique SKU, supplier offers separate, balanced ledger tests |
| 3 | Cash purchase invoice (invoice + receipt + payment together, per 2026-12-02 decision), inventory valuation and movements (reservations moved to Phase 4, 2026-12-02) | Duplicate invoices, weighted average and rollback reconcile |
| 4 | Per 2026-12-03 decisions: 4A one-step wholesale cash sale; 4B manually entered COD orders (reservations, awaiting purchase, courier list, dispatch, all-or-nothing delivery/failure); 4C returns (saleable restock at original cost, damaged write-off) and refunds | End-to-end wholesale and COD sale with historical cost; no negative stock |
| 5 | Shipping, courier settlement, discrepancies, expenses, treasury | Partial/duplicate settlement tests, no repeated revenue/fees, expense reports |
| 6 | Dashboard, P&L, cash flow, balance sheet, subledger reconciliation, period controls if approved | Reports match ledger and stock, permission tests |
| 7 | Website integration, outbox/retry, manual recovery | Signed test events, duplicates, mismatches, retry and status sync |
| 8 | Opening balances/import, UAT, security, backup/restore, deployment | Owner/accountant signoff, restoration test, production runbook |

## Phase prompt template
Read CLAUDE.md and relevant docs. Inspect actual repository. Implement only Phase X / feature Y. List proposed files, invariants, migrations, affected modules and tests. Flag decisions before coding. Use approved architecture, Arabic RTL Almarai and no Livewire. Run relevant tests against appropriate DB. Report actual results and remaining gaps. Do not implement later-phase features or install packages without justification.

## Launch checklist
Confirm data ownership, credentials, private attachments, HTTPS, debug off, scheduler/queue configuration, backup and restoration, migration dry-run, reference seeders, opening balance reconciliation, accountant approval, statutory compliance assessment, staff training and rollback plan. No production destructive seed/reset. Verify logs and error alerts. P1 enhancements only after core stability.
