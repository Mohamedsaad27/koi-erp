---
paths:
  - "app/Modules/Shipping/**"
---

# Shipping and COD settlement rules

Detail: `docs/BUSINESS_RULES.md` §6 Shipping and settlement; `docs/ACCOUNTING_RULES.md` §3 (courier rows), §6 Worked example; `docs/DATABASE_SCHEMA.md` (Shipping rows).

- Shipping owns shipments and courier settlement documents. It calls Sales public delivery/return actions and Finance for settlement postings.
- Record expected COD, actual collected, shipping fee, return fee, collection fee, remittance and discrepancy per settlement.
- Settlement never recognizes revenue. Remittance clears the courier receivable; fee deductions clear the accrued courier payable or, if not yet accrued, are expensed once.
- Actual funds received must equal the treasury posting. Unexplained shortages stay receivable/disputed until an approved resolution.
- Partial settlements across statements use cumulative caps; a shipment's amounts are never allocated twice (`settlement_items.operation_key` unique). Return-only fee lines are allowed.
- External statement reference is unique per courier when supplied.
- Shipping costs of failed deliveries are still recognized; returned goods stay in transit until received and inspected.
- Courier operations are manual in MVP; courier APIs are P1 and need approval.
