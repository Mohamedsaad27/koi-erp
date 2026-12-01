# ADR 0001 — Modular MVC in one Laravel application

Status: architecture choice confirmed in principle; implementation details proposed.

Context: small internal ERP, 1–2 users, financially sensitive operations, multiple suppliers and future growth. GLOWI references use four-layer clean architecture and custom scaffolding; importing them wholesale conflicts with requested MVC simplicity.

Decision: Laravel + MySQL modular monolith, domain-oriented folders, thin controllers, Eloquent and explicit Actions/Services. Module-owned writes and narrow public boundaries. No mandatory repositories or custom scaffolding. Blade server-rendered Arabic-only RTL Almarai; no Livewire. Native provider registration proposed.

Alternatives: full clean architecture/DDD (more ceremony), flat MVC (weaker ownership), microservices (unnecessary distributed consistency). Consequences: fewer abstractions, straightforward deployment and atomic cross-module transactions; requires disciplined boundary tests and explicit ownership. Revisit only with evidence of complexity or scale that justifies change.
