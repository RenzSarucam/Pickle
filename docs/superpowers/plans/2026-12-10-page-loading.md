# Page loading implementation plan

**Goal:** Show a smooth, theme-aware loading screen during startup and slow navigation, with accessible recovery.

**Architecture:** A focused inline startup controller and critical loader styles in the shared layout run independently of Vite downloads. The controller observes app readiness and Livewire navigation, preserving the overlay across page replacements. Existing mutations retain their local loading states.

**Spec:** `docs/superpowers/specs/2026-12-10-page-loading-design.md` (approved).

**Execution:** Native, in the user's existing project directory as required by the approved project plan. No new worktree, dependencies, database fixtures, or deployment.

## Constraints and review focus

Preserve saved/server themes, approved navy/lime design, Inter, current authorization, UTC session rules, and background polling. No simulated percentages, automatic mutation retries, or forced delay after readiness. Test canceled/fast navigation, asset failure, offline recovery, focus restoration, and history restoration so an overlay cannot leave the app blocked.

## Task 1: Loading and recovery

- [x] Write a real Chrome/Playwright regression in `tools/browser-page-loading.mjs`: withhold startup assets, require a visible loader before releasing them, then require it to disappear. Watch it fail before implementation.
- [x] Add critical CSS, a focused controller, and shared Blade markup; register readiness at the end of `resources/js/app.js`. Show navigation feedback after 250 ms; show recovery after 8 seconds or an asset failure/offline event. Retry navigates only to the intended same-origin GET page; cancel aborts the outstanding navigation and restores the current page.
- [x] Extend browser verification for failed assets, slow and canceled navigation, offline/retry, Back/Forward, reduced motion, no-JavaScript fallback, and keyboard accessibility. Inspect six PRD widths in both themes; save and review screenshots.
- [x] Run browser checks, existing Artisan tests with tools/php, npm.cmd run build, and diff checks. Check MySQL availability separately and report unavailable concurrency verification accurately.
- [x] Obtain an independent review, resolve actionable findings, and record actual evidence in the execution ledger and implementation status.
