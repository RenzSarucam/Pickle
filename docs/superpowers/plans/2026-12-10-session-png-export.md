# Session standings PNG export

User request: add PNG export beside session XLSX on the pictured session detail page. Reuse the existing rankings preview/download design for the selected session's standings, with session name/date/venue and gold/silver/bronze crowns. Use existing session XLSX permissions (active administrators and facilitators); broad rankings exports remain administrator-only.

Implementation: a session-specific GET/HEAD route and snapshot service fix the filter to the route session under the existing control lock. Share the existing preview component and renderer; retain pagination, filename numbering, explicit downloads, fresh HEAD authorization, and error recovery. Add no dependencies or database schema changes.

- [x] Write failing session isolation, empty/missing session, and fresh staff authorization tests before implementation.
- [x] Implement the session snapshot/route and shared preview; add session filenames and podium crowns to the canvas renderer.
- [x] Verify PHP tests, build, actual PNG download, unrelated-session exclusion, both themes at all six PRD widths, and the existing global export regression.
- [x] Review the change and record actual evidence in the implementation ledger/status. No push or deployment requested.
