---
paths:
  - "app/Modules/Access/**"
  - "app/Modules/*/Policies/**"
  - "app/Modules/*/Requests/**"
  - "app/Modules/*/Controllers/**"
  - "app/Modules/*/Routes/**"
  - "app/Http/**"
  - "app/Shared/**"
  - "routes/**"
  - "config/{auth,session,filesystems,logging,cors}.php"
---

# Security rules

Detail: `docs/PROJECT_CONSTITUTION.md` §8 Security and audit; `docs/PRD.md` Roles and ADM-01.

- No public registration. Deactivated users lose access immediately.
- Every controller action authorizes via a Policy; Form Requests validate input; Actions re-check business eligibility.
- Roles: Owner (all operations, financial reports, approval/reversal, configuration); Operations (master data, draft purchases, fulfillment, shipment and expense entry). Restricting Operations from financial posting, reports and purchase costs is proposed; default to least privilege.
- Private attachments (supplier invoices, financial evidence) use authorized download routes. Validate MIME and size, generate storage names, never store large binaries in the DB.
- Rate-limit login and integration endpoints. Secure cookies, HTTPS, no debug mode outside local.
- Audit sensitive mutations through the Shared audit action inside the same transaction.
- Business exceptions are named and handled centrally; show safe Arabic messages, never stack traces or internal data.
