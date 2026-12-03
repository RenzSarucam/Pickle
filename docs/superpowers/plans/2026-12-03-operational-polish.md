# Operational polish implementation plan

**Goal:** Add 19 explicitly requested fictional live players, improve button/card spacing, move the sidebar account above navigation, reduce click delays, and default new games to first-to-target (11–10 is valid).

**Architecture:** Preserve the approved operational dashboard and existing historical scoring snapshots. Keep all writes behind domain authorization/transactions; archive sample players through the existing Admin action. Optimize redundant rendering queries and icon work; place the Vercel function in Singapore alongside Supabase.

**Tech stack:** Laravel, Livewire, Alpine, existing CSS, PostgreSQL/Supabase, community PHP Vercel runtime. No Docker.

- [x] Add failing regressions for new-session one-point wins and unnecessary court-card queries. Preserve explicit legacy win-by-two snapshots.
- [x] Implement scoring defaults, conditional modal queries, coalesced icon refresh, navigation and visible request feedback, Singapore region.
- [x] Refine spacing and equal card rows; place account at top of sidebar. Check six widths in both themes using installed Chrome.
- [x] Add exactly 19 labelled fictional players through PlayerService in one guarded, repeat-safe live transaction; no attendance/results.
- [x] Run PHPUnit, formatting/build, browser checks, one final independent review, then push to the existing deployment branch and verify live behavior.

## Evidence / rulings

- Existing approved work branch `build/pickle-geng` is the isolated feature branch; working tree began clean at `badefd4`.
- User explicitly authorized live sample data. Existing archive action removes active listings while preserving history; no destructive deletion added.
- Baseline public login: 2.98 s; response region `sin1::iad1` confirms the PHP function runs in Washington while Supabase is Singapore. Official Vercel region configuration supports one Singapore region on Hobby.
- CourtCard currently reloads participants for the same result game and queries swap candidates even when the dialog is closed. JavaScript redraws icons on every morphed element.
- Ruling: preserve explicit historical win-by-two support; new session UI offers first-to-target only. Existing live snapshots are not rewritten.
- Three new regressions first failed on true defaults and duplicate match queries, then passed. Final SQLite suite: 85 passed, 360 assertions, one PostgreSQL-only skip. Formatting and Vite build pass. No Docker/MySQL/PostgreSQL test service started.
- Court cards avoid four unnecessary queries in the ordinary closed-dialog state; parent dashboard no longer eagerly loads participants that each child must fetch independently. Modal identity stays locked and stale-action regressions pass.
- Browser: 36 pages across widths 375/390/768/1024/1440/1920 and both themes; no overflow, broken images, or JavaScript errors. Card row heights and >=8px icon gaps checked. Representative screenshots inspected. Sidebar navigation retained the document across Players/Statistics/Dashboard and charts rendered after repeat visits. Workflow verified invalid tied scores, valid 11–10 rotation, next-game start, theme persistence, registration, live star feedback and persisted rating, search.
- Live provisioning created exactly 19 labelled `(Sample)` players through PlayerService; guarded PostgreSQL advisory-locked transaction. Repeat execution created zero duplicates. No attendance or game rows created. IDs/marker manifest stays ignored in `.runtime/requested-sample-players.json`.
- Final independent review found no remaining Important/Critical issues. Its polling finding was corrected: retain specified 4-second updates with visibility gating rather than trading freshness for speed.
- Deployment `76a4978` verified at `https://pickle-geng-app.vercel.app`: new CSS, authenticated dashboard/top sidebar account, live sample listing, and first-to-target session form all pass. Actual response region changed from `sin1::iad1` to `sin1::sin1`. Observed warm authenticated responses: dashboard 268 ms, player directory 444 ms, session form 403 ms (individual observations, not a load benchmark). Private details/reports remain ignored. Live games were not created just for verification.
