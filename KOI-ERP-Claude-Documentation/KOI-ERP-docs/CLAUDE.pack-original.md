# KOI ERP — Agent instructions

Build an internal ERP for KOI Cosmetics, not a storefront. Approved: Laravel, MySQL, Modular Monolith, MVC, Arabic-only RTL UI, Almarai, no Livewire. Proposed defaults: Blade, Tailwind, Alpine.js, native Laravel providers, Eloquent. No SPA or microservices. Technical identifiers and documentation are English.

## Read before coding
- `docs/PROJECT_CONSTITUTION.md` — binding engineering rules.
- `docs/MODULE_ARCHITECTURE.md` — module layout and dependency rules.
- `docs/PRD.md` — scope and priorities.
- `docs/DECISIONS.md` — confirmed choices and unresolved decisions.

For inventory/sales read `docs/BUSINESS_RULES.md`; for any monetary effect read `docs/ACCOUNTING_RULES.md`; for persistence read `docs/DATABASE_SCHEMA.md`; for cross-module changes read `docs/MODULE_DEPENDENCIES.md`; for UI read `docs/UI_DESIGN_SYSTEM.md`; for external interfaces read `docs/API_SPECIFICATION.md`. Always consult `docs/TESTING_STRATEGY.md` and the active phase in `docs/DEVELOPMENT_ROADMAP.md`. Consult relevant ADRs.

## Workflow
1. Inspect repository, installed versions, existing patterns and tests; do not assume scaffolding exists.
2. Identify owner module, invariant, scope, migration, security and concurrency implications.
3. Propose a focused implementation plan; flag unresolved business decisions that affect correctness before implementing them.
4. Implement the smallest complete vertical slice; avoid unrelated edits or speculative packages.
5. Run relevant tests and formatter; inspect changed files and migration safety.
6. Report changed files, actual test results, assumptions, blockers and documentation changes.

## Non-negotiables
- Thin controllers, Form Requests, Policies, explicit Actions/Services, Eloquent; no mandatory repository per model.
- Never trust client totals or stock; no floats for money; fixed decimal arithmetic and explicit rounding.
- Owned stock only is an asset; no negative owned stock; immutable stock movements and posted journals.
- Critical stock/financial changes occur in one MySQL transaction; lock rows consistently; retry safely; external calls after commit.
- No duplicate sales, settlements, expenses or ledger postings. No deletion of posted records; reverse explicitly.
- No English UI labels, no Livewire; all validation, notifications, errors and statuses localized in Arabic.
- Never expose secrets or run destructive production commands without explicit approval.
- Do not claim a feature passes unless actually verified.

## Conflicts
Explicit owner-approved decisions control scope; constitution controls engineering invariants. ADRs document approved changes and must be reconciled with affected documents. If documents conflict, stop the affected implementation, describe the conflict and seek a decision. Never silently rewrite authoritative docs. Proposed defaults are not owner approvals.
