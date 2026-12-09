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

Final: fixed critical database-target isolation and all Important review findings â€” targeted REDâ†’GREEN regressions plus full green SQLite/MySQL suites. Additional closing-extension duration regression also REDâ†’GREEN.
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

## December 7, 2026: Rankings PNG export

User approved the navy/lime Top 3 podium and Rank 4 onward list, explicitly requiring actual per-player Games rather than the example's fixed counts. Implemented inline against that approved conversation design; plan: `superpowers/plans/2026-12-07-rankings-image-export.md`.

Ruling: use deterministic browser Canvas PNG rendering with bundled Inter and no new dependency or image service. Data comes from ReportExportService's authorized control-lock snapshot and existing LeaderboardService. GET prepares the preview; HEAD rechecks current active-admin access before each download. Both remain private/no-store. Retain XLSX separately. Images use a fixed navy/lime share design regardless of app theme. Oversized lists split into numbered PNGs at 1200px wide and at most 3600px tall, repeating the podium while preserving all remaining ranks. Cost if wrong: several files for very long standings, explained in the preview.

RED -> GREEN: four new PHP tests initially failed on missing endpoint/controls. They now verify 20 real test-fixture players with unequal completed-game counts, exact ranking projection/tie flags, Manila filter boundaries, unfinished-game exclusion, empty periods, malformed dates, current role changes, inactive/guest denial, HEAD authorization, no-store headers, and admin-only controls. Browser regression initially failed on missing Export PNG. Actual PNG download then revealed focus was not restored because the initiating button was disabled while preparing the image; added explicit focus restoration on dialog close and verified Escape.

Verification with `PHP_INI_SCAN_DIR=tools/php`: targeted image/XLSX exports passed (6 tests, 185 assertions); full `php artisan test` passed (98 tests, 602 assertions, 1 deliberate PostgreSQL-only skip). `npm.cmd run build` passed. Pint `--test` on changed PHP files passed. New JS/browser scripts passed `node --check`; `git diff --check` passed.

Chrome/Playwright against the existing isolated QA SQLite server at 127.0.0.1:8766: generated/downloaded an actual 24-player PNG and verified its PNG signature, all player names drawn, Escape/focus, controls and preview at 375/390/768/1024/1440/1920 in both themes, custom-date forwarding/empty periods, a 20-player image, 1/2/3-player layouts, a long Unicode podium name, 150-player pagination without omitted names or oversized canvases, denied HEAD download, and recoverable network failure. Final complete browser run passed with no JavaScript errors. An earlier exact label lookup included the select's nested options and was corrected to use its combobox role; one subsequent filter-to-preview timing failure did not reproduce in the full rerun or three fast repetitions. The harness now explicitly waits for the all-time Livewire response before continuing; its final fast run also passed.

Visually inspected the real PNG, mobile light preview, desktop controls, and 24-panel controls/preview contact sheet. Artifacts are ignored under `.runtime/rankings-export`. Browser layout fixtures are intercepted test responses, never inserted production records. No normal-application migrations, demo seeding, or operational-record writes were performed outside the isolated PHP tests; browser checks change only the QA staff theme preference. This is targeted rankings/export visual QA, not a repeat of the entire app matrix. Fresh independent review reported no actionable findings.

MySQL concurrency suite not run: configured local port 33076 is not listening. PostgreSQL-only suite, live Vercel delivery, and physical phones were not verified. Existing local server on port 8765 receives the source/build changes. No commit, push, or deployment performed.

## December 9, 2026: Player photo preview and crop

Replaced the native file field in the existing player form with a round preview, Choose/Change photo action, and an inline square crop editor. Pointer drag, keyboard arrows, 1–3× zoom, cancel/Escape, undo, and retry are supported. Browser canvas produces a 512 × 512 JPEG; existing Livewire upload, server image-content/type/size/dimension validation, generated filenames, service authorization, and rejected-save cleanup remain in effect. No dependencies or schema changes. The UI blocks submit while cropping/uploading and clears unsaved state on close. Existing photos display when editing. Shared native dialogs now obtain their accessible name from their heading so Register/Edit labels stay current during Livewire morphs.

RED ? GREEN: `node --test tests/js/photo-crop.test.mjs` first failed on the missing crop module, then passed 2 bounded geometry tests. Actual Chrome checks exposed focus timing and deferred close/reopen state; both were corrected and regression-tested. A network-error test initially matched an outdated Livewire route and was corrected to match the installed hashed upload route. The persisted-preview check required the isolated QA server's APP_URL to explicitly use port 8766; no normal environment file was changed.

Final verification with PHP_INI_SCAN_DIR=tools/php: `php artisan test --compact` passed 98 tests / 602 assertions, with 1 deliberate PostgreSQL-only skip. Targeted upload/domain tests passed 13 tests / 61 assertions. `npm.cmd run build` passed; Pint --test for PlayerManager, JS syntax checks, crop geometry tests, and git diff --check passed. MySQL concurrency suite unavailable: configured local port 33076 is not listening; no concurrency logic changed.

`node tools/browser-player-photo.mjs` passed on Chrome against the existing isolated QA SQLite database at 127.0.0.1:8766. Verified 375/390/768/1024/1440/1920 in both themes, no horizontal dialog overflow, actual keyboard/pointer crop adjustment, zoom, invalid type/corrupt content, cancel/Escape, close/reopen reset, failed upload/retry, undo, actual 512px crop upload/save, existing saved image preview on edit, and clean new form state. No browser JavaScript errors. Reviewed the 24-panel picker/crop screenshot contact sheet; artifacts/report are ignored under .runtime/player-photo. Only labelled QA player records were added to the isolated QA database; no production or normal player records were changed. Physical devices, PostgreSQL concurrency, and deployment were not verified. No commit, push, or deployment performed.

## December 9, 2026: Dropdown arrow spacing

Single-select controls now use a theme-aware chevron positioned 14px from the right, with 44px right padding so text stays clear. Native select semantics and keyboard behavior remain; Windows forced-colors mode restores the browser arrow. On small screens the player-count note takes its own row so Skill level and Status labels remain readable with the added arrow spacing.

Verification: npm.cmd run build and git diff --check passed. Chrome on the isolated QA server passed 12 combinations (375/390/768/1024/1440/1920, dark/light), checking inset/padding/icon size, 44px control height, no page overflow, real keyboard selection, and forced-colors fallback. Visually reviewed the final contact sheet plus mobile dark and desktop light captures. Artifacts and the one-off verification script remain ignored under .runtime/dropdown-spacing. No PHP/domain logic changed, so the PHP/concurrency suites were not rerun for this CSS follow-up. No deployment performed.

## December 9, 2026: Broader dropdown/menu audit

Inspected all select, summary, and account-menu templates. Existing shared select styling already covers settings, session setup, statistics/rankings periods, player filters, quick registration, history filters, and swap forms. Added shared theme-aware chevron tokens for single-selects and expanded Notes/custom court names, Add court, and attendance summaries. Disclosure icons sit inside 14px right padding, rotate for open state, and preserve native details keyboard operation. Queue triggers retain a nonshrinking 44px target; queue popovers gain 6px inner padding around their action buttons. Correction disclosures gain internal padding and a 44px minimum height. Forced-colors mode restores native disclosure markers. Account menu was already centered and was verified without changing its layout.

Verification: npm.cmd run build passed. Chrome on the isolated QA server checked ten actual routes at 375/390/768/1024/1440/1920 in dark/light (120 combinations): native select padding/inset/height, disclosure padding/icons/height, no page overflow, account menu bounds and Escape, and native disclosure keyboard/forced-colors behavior. No JavaScript errors. The current QA session has no active queue/Add court controls, so labelled browser-only layout samples verified these states in another 12 combinations, including native expand/collapse and queue popup bounds/padding. Samples do not insert database records or exercise mutations. Reviewed the 124-capture contact sheet and representative full-size mobile disclosure/menu captures. Reports, screenshots and one-off scripts remain ignored under .runtime/dropdown-audit. CSS-only changes: PHP/concurrency suites were not rerun. No normal data edits, commit, push, or deployment.
