---
paths:
  - "tests/**"
  - "phpunit.xml"
  - "app/Modules/*/Database/Factories/**"
  - "app/Modules/*/Database/Seeders/**"
  - "database/factories/**"
  - "database/seeders/**"
---

# Testing rules

Detail: `docs/TESTING_STRATEGY.md` (scenarios T01–T35 and UAT). Read only the scenario IDs relevant to the change.

- Installed framework is PHPUnit 12 (see the Boost guidelines). Do not add Pest without approval.
- Tests run on the MySQL database `koi_erp_testing` (set in `phpunit.xml`), so locking, decimal, constraint and concurrency tests run on real MySQL. Never point tests at the `koi_erp` development database; `TestDatabaseConfigurationTest` guards this.
- Test behavior, not just HTTP status: authorization, validation, state transitions, ledger effects (balanced, posted once), stock movements, rollback on failure, duplicate/retry handling and boundary caps.
- For money flows, assert journal balance and reconcile against the worked-example scenarios (T11, T12, T35) where applicable.
- Factories produce valid, deterministic states. Demo data stays isolated from production seeders.
- When a test touches money or stock, the accounting and inventory rules apply even though the file lives under `tests/`.
- Run the relevant tests and `vendor/bin/pint --dirty`; report actual pass/fail/skipped and the DB driver used.
