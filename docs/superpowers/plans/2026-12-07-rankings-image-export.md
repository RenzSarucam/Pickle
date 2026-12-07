# Rankings image export implementation plan

Product: existing sports operations software.

> Execute inline with Superpowers executing-plans and test-first verification; request one fresh review after implementation.

**Goal:** Add the user-approved Pickle Geng PNG export: Top 3 on a 2/1/3 podium and every remaining ranked player below, using actual filtered completed-match statistics.

**Approved design:** The conversation's 20-player poster is the visual reference. Its fixed example game counts are explicitly excluded: actual per-player Games/Wins/Losses/Win % come from LeaderboardService. Keep navy/lime branding, label the selected period and generated Manila time, preserve exact-tie indicators and existing ranking rules. PNG is additional to XLSX; existing administrator-only export permissions apply.

**Architecture:** ReportExportService exposes an authorized, control-lock snapshot as plain JSON; the browser renders deterministic Canvas PNGs with bundled fonts. A native accessible preview dialog supplies downloads. Long lists split at a safe canvas height into numbered images without dropping players. Reauthorize each download through the same protected endpoint. No image-generation service, GD, new package, schema change, or production fixtures.

**Alternatives:** Server PNG requires unavailable image extensions or a separate rendering runtime. SVG alone is less convenient for group-chat sharing. Canvas uses the existing browser and deploys with the current Vercel PHP setup.

**Workspace ruling:** Continue in the user-requested working directory and existing build/pickle-geng branch so the running local application receives the change; no new worktree, push, or deployment.

## Review focus

- Guests, facilitators, deactivated users, and changed roles cannot retrieve data or authorize downloads; JSON is private/no-store.
- Different per-player game counts and filtered Manila dates match existing rankings; ongoing matches never contribute.
- Empty results and fewer than three players have honest output, with no invented podium occupants.
- Very long/Unicode names and large standings retain all players and rank numbers within safe image dimensions.
- Export remains usable at all six PRD widths in both UI themes, including keyboard/Escape/focus and clear failure/loading states.

## Implementation

- [x] Write failing PHP tests for real unequal game counts, filters, validation, empty data, permissions, HEAD authorization, and export controls.
- [x] Implement protected JSON snapshot and report route; preserve existing XLSX behavior.
- [x] Write failing browser checks for preview and real PNG download; cover 20+ players, fewer than three, long names, pagination, denied downloads, and network failure.
- [x] Implement Canvas poster renderer, export dialog/controls, responsive styling, and cleanup/error handling.
- [x] Run targeted PHP and browser checks, production build, all six widths/both themes; inspect rendered poster and controls. MySQL suite unavailable: configured local port 33076 is not listening.
- [x] Obtain a fresh review (no actionable findings), record evidence in the execution ledger/status/testing docs, and leave changes locally reviewable.

Evidence: full isolated PHP suite 98 passed / 1 PostgreSQL-only skip / 602 assertions. Targeted exports 6 passed / 185 assertions. Build and changed-PHP Pint checks passed. Browser verified actual 24-player PNG bytes/download, all 12 viewport/theme combinations, selected custom-date filtering, 20-player preview/download, 1/2/3/150-player layouts, Unicode/long names, multipart output, fresh download denial, network failure, and Escape/focus restoration. Screenshots and actual PNG inspected. See EXECUTION_LEDGER for the test-first record, synchronization adjustments, and limits.
