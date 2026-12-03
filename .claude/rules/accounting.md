---
paths:
  - "app/Modules/Finance/**"
  - "app/Modules/Purchasing/**"
  - "app/Modules/Sales/**"
  - "app/Modules/Shipping/**"
  - "app/Modules/Inventory/**"
  - "app/Modules/Expenses/**"
  - "app/Modules/Reporting/**"
  - "app/Modules/Integration/**"
---

# Accounting rules

Applies to any code with a monetary effect, wherever it lives (also migrations, jobs, commands and tests touching money). Detail: `docs/ACCOUNTING_RULES.md` §1 Ledger, §3 Posting matrix, §4 Valuation and money, §5 Reporting definitions, §6 Worked example.

- Only Finance writes journals. Other modules call Finance public actions (`PostJournal`, `ReverseJournal`, `RegisterPayment`) with a posting DTO carrying source type/id, posting purpose and subledger dimensions. Finance never reads feature models to compute postings.
- Use the posting matrix in `ACCOUNTING_RULES.md` §3; do not invent accounts or entries. Chart-of-accounts codes in §2 are a seed proposal.
- Unique source + purpose + version prevents duplicate posting; repeating an operation returns the original result.
- Invoice, ownership receipt and payment are independent facts. Invoice before ownership posts to purchase clearing/advance, never to inventory.
- Partial deliveries post only delivered amounts, with deterministic discount/shipping allocation.
- COD: delivery debits courier receivable; remittance and fee deductions only clear receivable/payable. A fee already accrued clears the payable and is not expensed again. Unexplained differences stay outstanding; never auto-expense them.
- Refund liability never exceeds the amount actually collected; unpaid returns reduce the receivable.
- Rounding (proposed): half-up to 2 decimals at the document line/posting boundary; allocate residuals deterministically to the final eligible line.
- Posting into a closed period is rejected when period controls are enabled.
- Tax: no assumed VAT rate or exemption; tax accounts only after an approved tax design.
- Business posting events are allowed only where the owner approved them in `docs/DECISIONS.md` (2026-12-02: cash purchases, with an optional shipping cost expensed to 6130 from the same treasury account (2026-12-04); 2026-12-03: sales at delivery, returns and damaged-return write-offs — wholesale cash sales implemented in 4A; COD dispatch 1510/1500, delivery 1400/4100+4300 with 5000/1510, and failed goods received back 1500/1510 implemented in 4B-2; returns 4400 / 2300 (or 1400 for COD goods refused at the door) with 1500 / 5000 saleable and 5100 / 5000 damaged, and refunds 2300 / treasury implemented in 4C). Every other business posting stays blocked until approved; accountant review before launch remains a gate.
