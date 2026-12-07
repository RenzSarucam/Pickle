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

All 15 plan deliverables are implemented locally. Detailed step file organization was adapted into behavior-focused suites; the phase matrix in IMPLEMENTATION_STATUS and actual tests are authoritative for completion. Local commits preserve implementation and remediation. Final results: SQLite 75/319; MySQL 77/352; build/platform/manifest validation passed; audits reported zero issues. Browser matrix 132 combinations and real mobile workflow passed; screenshots/contact sheets were inspected.

The independent reviewer rejected the first implementation commit for consequential safety/stale-action/consistency issues. StaleActionTest and ReviewRegressionTest first reproduced the defects; guarded database entry points, original session/match/intent binding, atomic quick registration, fresh participant identities, consistent date scopes, and report snapshot locking fixed them. ReportSnapshotTest reproduced split workbook winners on separate MySQL connections before the snapshot fix and then passed. No second review is claimed.

Ruling: Each MySQL suite provisions a new workspace-owned test database rather than resetting/deleting a reused database. Earlier committed race fixtures contaminated a reused-database rerun; a fresh database fixed test isolation. Cost if wrong: local test databases consume disk until deliberately cleaned up.

Ruling: QA/test bootstraps reject mismatched effective parsed connections and cached configuration before migrations. No unsafe real-data reproduction was attempted. Cost if wrong: an unmodeled configuration path could remain; harmless URL/cache sentinels cover the known paths.

Ruling: Keep the new repository branch locally without a merge/push/PR. There is no existing base branch or remote to integrate with. Cost if wrong: the user must choose a remote/integration destination later.

Final: fixed critical database-target isolation and all Important review findings — targeted RED→GREEN regressions plus full green SQLite/MySQL suites. Additional closing-extension duration regression also RED→GREEN.
Ruling: the user's explicit instruction to fix verified problems authorizes resolving both minor findings rather than applying the execution skill's default deferral. Cost if wrong: extra verification effort; no new scope or external side effect.
Final: minor (resolved): authorize before photo storage; clean up stored images on rejected saves. DeliveryPolishTest first reproduced both orphan cases, then passed.
Final: minor (resolved): standalone Queue polls/rebinds by current session. DeliveryPolishTest first reproduced stale mounting, then passed without reload.

Deployment/HTTPS/physical devices/backup restoration remain target-specific verification responsibilities. All review exclusions and decisions are collected in FINAL_REVIEW.md and FINAL_REPORT.md.

Final visual refinement: 44px minimum widths for compact text/queue/pagination controls; chart datasets and labels now use the active theme tokens and update on theme change. Production asset build and the browser matrix were rerun for these changes.

## December 7, 2026: Browser tab icon

User requested and approved the navy/lime `pg` favicon. Added `public/favicon.svg`, linked it from the shared guest/staff layout, and added an exact Vercel static route before the PHP catch-all. The previous `public/favicon.ico` is empty. No database or staff account changes.

Verification: with `PHP_INI_SCAN_DIR` set to `tools/php`, `php artisan test --filter=AuthenticationTest` passed (5 tests, 50 assertions). `npm.cmd run build` passed. PowerShell XML parsing accepted the SVG; JSON parsing accepted the Vercel routes; `git diff --check` passed. No new tests were added for this static asset/configuration change. Browser appearance, deployed asset delivery, and the six-width/two-theme matrix were not verified for this change. Changes remain local; no deployment or push performed.

## December 7, 2026: Theme persistence during navigation

Reproduced the reported mobile bug with `node tools/browser-theme-navigation.mjs`: after Open Play then Players, the document theme was `dark` while local storage still contained `light`. Livewire replaces root HTML attributes but deduplicates identical head scripts, so the first-paint initializer did not run again. The shared layout now renders the staff member's saved theme and registers a stable `livewire:navigated` handler to restore the valid local preference and notify existing chart listeners.

RED -> GREEN: the same mobile navigation assertion failed before the layout change and passed afterward. Expanded the regression to real link clicks at 375/390/768/1024/1440/1920 pixels in both themes, including More -> Statistics, Back/Forward, refresh, and server preference fallback with local storage cleared. An initial expanded run exposed a test timing race; the harness now waits for Livewire's navigation-complete event before the next action. Final run: all 12 combinations passed, no JavaScript errors, no horizontal overflow on the inspected Statistics page. Screenshots and report are ignored under `.runtime/theme-navigation`; visually inspected the 12-panel contact sheet and full mobile light screenshot. This is targeted theme/navigation QA, not a repeat of the full application visual matrix.

Used the existing isolated `.runtime/qa.sqlite` database on a separate local server at 127.0.0.1:8766; no migrations, demo seeding, or production data changes. With `PHP_INI_SCAN_DIR=tools/php`, `php artisan test --filter='AuthenticationTest|EdgeCaseTest'` passed (11 tests, 87 assertions). `npm.cmd run build`, `node --check tools/browser-theme-navigation.mjs`, and `git diff --check` passed. Normal local login at port 8765 returned HTTP 200 and includes the updated initializer. MySQL concurrency suite not rerun: no domain/database mutation logic changed. No deployment or push performed.

## December 7, 2026: Theme button icon

The theme button always rendered a Sun icon, and the frontend icon registry had no Moon entry. Extended `browser-theme-navigation.mjs` before the fix: it failed because `svg.lucide-moon` was absent with dark mode active. Added Moon to the existing Lucide registry and Alpine-controlled icon wrappers: moon indicates current dark mode; sun indicates current light mode. The button listens to the existing theme-change event so icons stay synchronized after toggles and navigation. Its accessible label names the next action (Switch to light/dark mode); its tooltip names the current theme. Updated the existing browser workflow selector for the dynamic accessible label.

Verification: `npm.cmd run build` passed. With `PHP_INI_SCAN_DIR=tools/php`, `php artisan test --filter='AuthenticationTest|EdgeCaseTest'` passed (11 tests, 87 assertions). `node tools/browser-theme-navigation.mjs` passed all 12 width/theme combinations, now asserting the visible sun/moon, hidden alternate icon, and accessible action label alongside preference persistence, navigation, history, and refresh. No JavaScript errors. Visually inspected `.runtime/theme-navigation/icon-contact-sheet.jpg`, showing both icons across all six widths. Both modified browser scripts passed `node --check`; `git diff --check` passed. Targeted browser QA used the isolated local QA database; no production changes, migrations, seeding, push, or deployment. MySQL concurrency tests were not rerun for this frontend-only change.
