# KOI ERP Documentation Index

Read on demand: open only the document and section your task needs. Task-to-document routing lives in the root `CLAUDE.md` ("Documentation routing"). This index records ownership and status.

## Authority

1. Owner decisions recorded in `DECISIONS.md` control scope.
2. `PROJECT_CONSTITUTION.md` controls engineering invariants.
3. Topic documents below are authoritative for their topic. Other documents may summarize them but must not redefine them.
4. Accepted ADRs in `adr/` record approved changes and must be reconciled into the affected documents.

If two documents conflict, the conflict is recorded in `DECISIONS.md` ("Documentation contradictions") and implementation of the affected area stops until it is decided. Proposed defaults are never owner approvals.

## Documents

| Document | Authoritative for | Status |
|---|---|---|
| `PROJECT_CONSTITUTION.md` | Engineering invariants, data source of truth per module (§12) | Proposed baseline + confirmed owner requirements |
| `PRD.md` | Scope, roles, capability IDs, nonfunctional targets | Proposed v1 |
| `BUSINESS_RULES.md` | Workflows and operational invariants (`BR-*`) | Proposed |
| `ACCOUNTING_RULES.md` | Ledger, posting matrix, valuation, money, report metrics (`AR-*`) | Proposed; accountant approval pending |
| `DATABASE_SCHEMA.md` | Tables, constraints, indexes, migration order | Logical design |
| `MODULE_ARCHITECTURE.md` | Module layout, layers, registration, boundaries | Confirmed in principle (ADR 0001) |
| `MODULE_DEPENDENCIES.md` | Module ownership and allowed call direction | Proposed |
| `DESIGN.md` | Visual specification: tokens, shell, forms, tables, dashboard, components, accessibility. Read before every UI change | Canonical (adopted 2026-12-01); tokens proposed |
| `UI_DESIGN_SYSTEM.md` | Superseded by `DESIGN.md`; still the source for navigation labels, representative screen content and status label samples | Superseded 2026-12-01 |
| `API_SPECIFICATION.md` | Website integration contract | Proposed; unverified |
| `TESTING_STRATEGY.md` | Test approach, scenarios `T01`–`T35`, UAT | Proposed |
| `DEVELOPMENT_ROADMAP.md` | Phases and exit gates | Proposed |
| `DECISIONS.md` | Confirmed / proposed / open decisions, contradictions | Living register |
| `adr/` | Architecture decision records | One file per decision |

## Identifier conventions

- `BR-<AREA>-NN` business rules: CAT catalog, PUR purchasing, INV inventory, ORD orders, RET returns, SHP shipping/settlement, EXP expenses/treasury, DAT dates/exceptions.
- `AR-<AREA>-NN` accounting rules: LED ledger, PST posting notes, VAL valuation and money, REP reporting definitions.
- `CAT-01` … `ADM-01` PRD capabilities; `T01` … `T35` test scenarios; `§n` numbered sections.
- IDs are stable: when a rule is removed, retire its ID rather than renumbering others. New rules get the next free number in their area.

## Maintenance

- Change a rule in its authoritative document only, then update cross-references.
- Record approvals in `DECISIONS.md` with date and approver; move the item from "Proposed" or "Open" to "Confirmed".
- Keep `.claude/rules/*.md` and `.ai/guidelines/koi-project.md` as short pointers plus critical invariants; never copy whole sections into them.
