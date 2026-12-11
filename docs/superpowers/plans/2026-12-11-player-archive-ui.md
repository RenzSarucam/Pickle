# Player archive dialog implementation plan

> Execute inline using executing-plans. The user approved implementation; preserve the current workspace and unrelated pending changes.

**Goal:** Replace the Players archive browser confirmation with an accessible, theme-aware application dialog.
**Architecture:** PlayerManager owns the selected archive target and freshly authorized confirmation. A focused Blade partial presents a native dialog; PlayerService retains all business rules.
**Tech stack:** Laravel 12, Livewire, Alpine, Blade, existing CSS tokens.
**Spec:** docs/superpowers/specs/2026-12-11-player-archive-ui-design.md

## Constraints

No new dependencies, schema, production data, or deployment. Preserve active-attendance restrictions and history. Use 44px controls and all six PRD widths/both themes. Use isolated tests/QA only.

## Review focus

- Cancel/Escape must leave the player active and restore focus.
- A player checked in after opening must be rejected at confirmation.
- Revoked admin/active permissions must be checked again.
- Long names and narrow screens must not overflow.
- Repeated submit/network failure must not imply successful archive.

## Task 1: Archive confirmation

Files: app/Livewire/PlayerManager.php; resources/views/livewire/player-manager.blade.php; resources/views/components/player-archive-dialog.blade.php; resources/css/player-archive.css; resources/css/app.css; tests/Feature/PlayerArchiveDialogTest.php; tools/browser-player-archive.mjs.

- [x] Add meaningful Livewire tests: selecting/canceling preserves the player, confirmed archive preserves membership history, attendance appearing after selection is rejected in the dialog, forbidden opening and revoked permissions reject, confirming without an open dialog does nothing.
- [x] Run through Artisan with tools/php; observe missing-method failures before implementation.
- [x] Add locked archive target state and beginArchive(int $id)/confirmArchive(): void. Keep existing archive(int $id) authorization/service behavior. Catch only validation rejections into dialog-scoped feedback.
- [x] Add native dialog with named title/description, Cancel autofocus, selected player name, history information panel, loading feedback and duplicate-submit guard. Prevent dismissal during submission; restore focus after cancellation and choose a safe fallback after successful removal.
- [x] Add scoped token-based CSS and an archive icon on the action; preserve other directory behavior.
- [x] Run isolated Artisan suite, scoped formatting, Vite build, diff check, and available MySQL suite.
- [x] Run actual Chrome regression on dedicated isolated QA server, verify cancellation, error recovery, success, focus, pending actions, reduced motion, six widths/both themes. Inspect captures and record evidence in status/ledger/testing docs.
- [x] Perform independent final review and resolve actionable findings. Keep changes uncommitted for user review.

Execution: completed locally December 11, 2026. Full Artisan suite 111 passed / 717 assertions / one PostgreSQL-only skip; scoped Pint, Vite build, diff check, actual browser matrix/recovery/archive checks passed. Independent read-only review found no actionable issues; requested navigation check was added and passed. MySQL port 33076 unavailable. No commit/push/deployment.
