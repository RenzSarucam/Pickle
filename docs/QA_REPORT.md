# QA evidence

Date: December 3, 2026 (Australia/Perth). This is development verification, not a deployment claim.

## Executed checks

- Laravel boots, local Vite production builds succeed, and Composer platform requirements pass with project-local GD enabled.
- Composer audit returned no advisories/abandoned packages. npm audit returned zero vulnerabilities. Results describe the resolved lockfiles at execution time.
- Initial MySQL suite: **51 tests, 230 assertions**, including separate-process activation, assignment, duplicate-result, and swap/start races, passed on official MySQL **8.4.13** with InnoDB. The ZIP checksum matched the official download page; mysqld.exe's Oracle America signature was valid. The database is new, local, workspace-owned, and isolated from XAMPP/user databases.
- Final fast suite: **75 tests, 319 assertions passed**. Final fresh MySQL suite: **77 tests, 352 assertions passed**, including report snapshot consistency and both assigned/waiting swap/start races.
- Standalone Playwright with installed Chrome executed **132 route/theme/width combinations**: 11 major routes × dark/light × 375/390/768/1024/1440/1920. All returned HTTP 200 with no page overflow, broken images, or browser errors in that run. Native player and More dialogs opened/closed.
- Real mobile browser workflow passed: login, illegal 11–10 final score error, legal 11–7 completion, next assignment, next game start, theme persistence after reload, player registration, interactive star selection, and directory search. Only isolated QA fixtures were changed.

## Defects found and resolved

- Skeleton's public-homepage example test conflicted with required authentication; replaced by meaningful auth/page suites.
- Composer optimized autoload stalled on this workstation; standard PSR autoload completed. Deployment must independently verify optional optimized generation.
- A score dialog initially resolved the current court game at submission. A regression reproduced an old dialog applying a score after another staff member rotated the court. The dialog now retains a locked original match ID; stale submission rejects without scoring the replacement game.
- Real browser validation initially closed a native dialog during Livewire morphing. `wire:ignore.self` now preserves the native open attribute while allowing its error contents to refresh. The same browser workflow then passed.
- Readability review increased operational player names, queue metadata, team/score controls, and light podium text contrast.
- Windows text rewriting briefly corrupted UTF-8 court-template punctuation; the encoding was repaired and page tests rerun.
- Independent review found critical test-target isolation and several stale action/atomicity/date/report consistency issues. Each consequential finding was reproduced against harmless fixtures, fixed, and verified by the full suites. Both minor findings were also reproduced and fixed under the user's explicit request to fix verified problems. FINAL_REVIEW.md records all findings and remediation.

## Visual inspection and artifacts

Screenshots and machine-readable browser reports are in ignored `.runtime/screenshots`, `.runtime/browser-report.json`, and `.runtime/browser-workflow.json`. Representative dark/light desktop/mobile screenshots were visually inspected for hierarchy, alignment, scores, queue, honest ties, navigation, and form/dialog states. Contact sheets support review of every major page. Additional screenshots after final UI changes are recorded separately when rerun.

The installed in-app browser skill was inspected, but its required JavaScript execution tool was not exposed. Local Chrome/Playwright was used as the fallback; no claim of in-app inspection is made. Taste marketing-only fullscreen/hero/shader checks conflict with the approved operational dashboard and were not used as completion gates.

## Limits

### December 7, 2026: Rankings PNG export

Verified locally against the approved Top 3 podium/remaining-player list design. Full isolated Artisan suite: 98 passed, 1 PostgreSQL-only skip, 602 assertions. Targeted image/XLSX checks: 6 passed, 185 assertions. Production build and changed-PHP Pint checks passed. Chrome verified real PNG download with all 24 existing QA ranked players, selected-date filtering, both themes at all six PRD widths, dialog Escape/focus, 1/2/3/20/150-player layouts, long Unicode names, pagination, denied downloads, and network recovery. The downloaded PNG and controls/preview contact sheet were visually inspected. Independent review: no actionable findings.

Artifacts: ignored `.runtime/rankings-export`; details and test-first history: EXECUTION_LEDGER. No production mutations or deployment. MySQL suite unavailable because the configured local server on port 33076 is not listening. No physical-phone or live Vercel verification is claimed for this feature.

The original limits below describe the initial V1 QA. Subsequent Supabase/Vercel deployment evidence and December 3 operational-polish checks are recorded in `docs/superpowers/plans/2026-12-03-operational-polish.md` and `docs/SUPABASE_VERCEL_REVIEW.md`.

No production host, HTTPS environment, public deployment, physical phone, or real outdoor screen was available. Automated viewport emulation and human screenshot review do not establish physical outdoor visibility. Production PHP patching, target-host permissions/optimized builds, HTTPS/cookie behavior, backups/restore, and scheduler operation remain deployment responsibilities documented in README.
