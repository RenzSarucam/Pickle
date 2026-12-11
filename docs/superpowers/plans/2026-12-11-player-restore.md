# Restore archived players implementation plan

**Goal:** Administrators can restore archived players themselves.
**Architecture:** One PlayerService operation, a Livewire action, and the existing player-card control pattern. Keep the current checkout and unrelated pending operational ledger notes.
**Spec:** docs/superpowers/specs/2026-12-11-player-restore-design.md
**Execution:** Inline using the already authorized small feature scope.

## Review focus

Fresh admin access; history/identity preservation; no automatic check-in; idempotent repeat; focus after filtered removal and pending failures.

## Task 1

- [x] Add tests/Feature/PlayerRestoreTest.php covering details/history preservation, no attendance/queue insertion, idempotence, revoked/inactive/facilitator access, deleted/missing targets and filter/action visibility. Observe failures before implementation.
- [x] Add restore(int $playerId, User $actor): void to app/Services/PlayerService.php with control/player locks, fresh authorization, and conditional activation.
- [x] Add restore(int $id): void to app/Livewire/PlayerManager.php; dispatch success and focus recovery. Add the archived-card Restore action and loading feedback in resources/views/livewire/player-manager.blade.php; add existing Lucide icon and scoped styling.
- [x] Run isolated Artisan suite, scoped Pint, npm.cmd run build, git diff --check and available MySQL suite.
- [x] Add tools/browser-player-restore.mjs. Verify actual QA archive/restore across all six widths/both themes; keyboard focus, duplicate suppression, filters, reload, errors and navigation. Use explicitly labelled isolated QA player only.
- [x] Inspect rendered captures, obtain independent final review, record actual evidence in docs/status/ledger/testing. No automatic commit/push/deploy.

Completed locally: isolated Artisan suite120 passed /752 assertions /1 PostgreSQL-only skip; scoped Pint/build/diff passed. Actual Chrome12 width/theme cases and pending/filter/persistence/navigation/network retry passed. Independent review had no Critical/Important findings; minor pending copy typo fixed and missing-ID coverage added. MySQL unavailable; no deployment.
