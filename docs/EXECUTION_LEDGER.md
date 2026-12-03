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

## Completion evidence

All 15 plan deliverables are implemented locally. Detailed step file organization was adapted into behavior-focused suites; the phase matrix in IMPLEMENTATION_STATUS and actual tests are authoritative for completion. Local commits preserve implementation and remediation. Final results: SQLite 72/311; MySQL 74/344; build/platform/manifest validation passed; audits reported zero issues. Browser matrix 132 combinations and real mobile workflow passed; screenshots/contact sheets were inspected.

The independent reviewer rejected the first implementation commit for consequential safety/stale-action/consistency issues. StaleActionTest and ReviewRegressionTest first reproduced the defects; guarded database entry points, original session/match/intent binding, atomic quick registration, fresh participant identities, consistent date scopes, and report snapshot locking fixed them. ReportSnapshotTest reproduced split workbook winners on separate MySQL connections before the snapshot fix and then passed. No second review is claimed.

Ruling: Each MySQL suite provisions a new workspace-owned test database rather than resetting/deleting a reused database. Earlier committed race fixtures contaminated a reused-database rerun; a fresh database fixed test isolation. Cost if wrong: local test databases consume disk until deliberately cleaned up.

Ruling: QA/test bootstraps reject mismatched effective parsed connections and cached configuration before migrations. No unsafe real-data reproduction was attempted. Cost if wrong: an unmodeled configuration path could remain; harmless URL/cache sentinels cover the known paths.

Ruling: Keep the new repository branch locally without a merge/push/PR. There is no existing base branch or remote to integrate with. Cost if wrong: the user must choose a remote/integration destination later.

Final: fixed critical database-target isolation and all Important review findings — targeted RED→GREEN regressions plus full green SQLite/MySQL suites. Additional closing-extension duration regression also RED→GREEN.
Final: minor (deferred): rejected player photo edits can leave validated orphaned images on the public disk.
Final: minor (deferred): standalone Queue needs reload when the current session changes.

Deployment/HTTPS/physical devices/backup restoration remain target-specific verification responsibilities. All review exclusions and decisions are collected in FINAL_REVIEW.md and FINAL_REPORT.md.
