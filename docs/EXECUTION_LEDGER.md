# Native execution ledger

Plan and Native execution approved December 3, 2026. Scope remains the complete PRD.

## Decisions

- Work in the specified initially empty directory on `build/pickle-geng`; no existing application branch requires a separate worktree.
- Composer's optimized classmap generation stalled twice. Standard PSR autoload generation completed. Local development uses nonoptimized autoload; a deployment host should verify optimized generation separately.
- PDO SQLite fast tests explicitly use `:memory:`. The skeleton's commented test database settings were corrected before domain migrations were implemented.
- SessionTransaction owns a control/session lock and a nested savepoint. Rejected operations roll back to the savepoint; the outer transaction commits authoritative expiration. This keeps stale UI actions from undoing Closing.
- Related plan test classes are consolidated into behavior-focused suites: OpenPlayWorkflowTest covers assignment, attendance, results, swaps, and timer; PageTest covers actual Livewire pages/forms and role protection. This changes file organization without reducing acceptance requirements.

## Executed evidence

- Frontend dependencies installed; initial and full-interface Vite builds succeeded.
- Health, schema, staff authentication, and score validation: observed missing-feature failures, then 23 tests / 69 assertions passed.
- OpenPlayWorkflowTest: observed missing service failures, then 10 tests / 68 assertions passed, including all four player/court capacity cases and independent rotation.
- Statistics/export/shuffle: missing statistics/export failures observed, then 5 tests / 20 assertions passed. Pure shuffle tests passed on first run and therefore are verification, not a claimed red/green cycle.
- PageTest: observed missing pages/components, then 4 tests / 34 assertions passed. Empty and populated route responses render; player/session forms write real records; facilitator management/export restrictions hold.
- Official portable MySQL download was interrupted by a connection reset; resumable retry underway. No MySQL concurrency pass claimed.

## Outstanding

Expand security/constraint/edge-case coverage; add explicit demo fixtures, complete user/deployment docs, actual browser QA in both themes, MySQL process races, and fresh independent final review. No deployment or production-readiness claim yet.
