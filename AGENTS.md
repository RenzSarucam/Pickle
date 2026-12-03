# Pickle Geng

Laravel/Livewire software for recreational doubles pickleball sessions. Version 1 scope and acceptance requirements live in `docs/PRD.md`; read the relevant section before changing behavior. Read the approved design and `docs/IMPLEMENTATION_PLAN.md` before implementing planned work. Resume from `docs/IMPLEMENTATION_STATUS.md` and the plan ledger; do not redo completed tasks.

## Engineering

- Use PHP 8.2+, Laravel 12, Livewire, Blade, Tailwind, Alpine, MySQL/InnoDB, Chart.js, and real XLSX exports. Keep business rules in focused services and templates presentational.
- Separate permanent players from authenticated staff. Staff roles are admin and facilitator. Check current active state and authorization on the server for every operation and download.
- Persist UTC instants; display/input Asia/Manila dates. Scheduled start and actual start are separate. A persisted end timestamp controls expiration.
- All session mutations serialize through the control/session lock. Acquire locks consistently: control, session, ordered courts, ordered matches, memberships, queues, reservations. Preserve unique active player and court assignments.
- A match has four unique players, two per team. Start freezes participants and snapshot scoring rules. Only completed matches affect competitive statistics. Corrections require administrator, reason, and audit; never rotate twice.
- Fairness overrides skill matching: oldest queue entries first; returning players join the back. Restore original priority when an unstarted assignment is released. Resting/checked-out/assigned/playing players are ineligible.
- Reconcile expiration on relevant mutations and every minute through the scheduler. Commit closing state even when rejecting a stale action. Ongoing games may finish; completed sessions never reopen.
- Preserve attendance events and historical participants. Archive players; require resolution of active attendance first. Validate image content and use generated filenames.
- Use isolated test databases. Never use migrate:fresh on user data, commit secrets, invent production records, or seed demo data automatically.

## Workflow and design

Use Superpowers for test-first implementation/debugging/verification; domain-modeling and codebase-design for terminology and module seams; UI/UX Pro Max for accessibility; Taste for hierarchy/alignment/rendered visual refinement. The approved operational dashboard takes precedence over marketing-page skill defaults. Caveman affects chat brevity only.

Run PHPUnit through Artisan, Vite through `npm.cmd run build` on this Windows host, and the separate MySQL concurrency suite when available. The `tools/php` local extension configuration must apply to Composer, tests, commands, and server. Read `docs/TESTING.md` once populated for exact commands. Record actual test/build/browser evidence; distinguish unavailable verification from passing checks.

Default dark navy/lime palette, Inter, clear Team A/Team B labels, readable scores/timer, explicit statuses, 44px targets, focus indicators, reduced-motion support, and persistent light theme. Inspect actual rendered pages at the six PRD widths in both themes before claiming visual verification.
