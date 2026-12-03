# Independent final review and remediation

The fresh reviewer examined implementation commit `1371edb`, the PRD/design/plan, source, tests, and evidence. Its verdict for that commit was **not ready for release**. The Native implementer reproduced the consequential findings and addressed them in one remediation batch; no second review is claimed. Final executed results are recorded in IMPLEMENTATION_STATUS and QA_REPORT.

## Fixed findings

| Finding | Fix | Verification |
| --- | --- | --- |
| Critical: DB_URL/cached configuration could redirect test or QA migrations | Fail-closed effective-connection guards before any fixture/migration; explicit disposable driver/database/host/port; neutralized URL and separate cache paths | DatabaseIsolationGuardTest URL sentinel executes no query; cached sentinel rejects; guarded QA bootstrap and fresh MySQL suite executed |
| Stale Dashboard/directory actions could target a newer session | Carry the rendered session ID in every operational action and validate its state transactionally | StaleActionTest: stale End and attendance reject without changing new session |
| Stale cancellation could silently become abandonment | Lock original match ID and cancellation/abandonment intent when opening dialog | StaleActionTest: another staff starts game; old Cancel rejects and game remains playing |
| Rejected activation could roll back expiration of a different current session | Reconcile actual current session outside the operation savepoint under control lock | StaleActionTest: expired current session persists Closing and unstarted cancellation despite rejected new activation |
| Failed quick check-in left a new permanent player | Register player and membership within one session operation/savepoint | ReviewRegressionTest: expired quick registration leaves no player and persists completion |
| Waiting replacement reused a participant identity | Create a fresh match-participant row for replacement | ReviewRegressionTest: second stale swap rejects; new player remains assigned; MySQL tests both waiting and assigned cross-court swap/start races |
| Date-filtered profile attendance and game history disagreed with displayed dates | Shared filtered check-in events scope profile attendance; history filters COALESCE(ended_at, assigned_at) | ReviewRegressionTest: Manila midnight game appears on displayed date; profile count/list and reopened XLSX session metric agree |
| Concurrent correction could split winners between workbook sheets | Capture all report arrays under the shared control lock/transaction, release it before writing XLSX | ReportSnapshotTest races correction on another process, reopens actual workbook, and confirms Game Results/Leaderboard agree |

An additional regression found while checking extensions now derives displayed total duration from actual start to the new operational end, including a closing interval. Its test failed at 195 versus expected 200 minutes, then passed after the fix.

## Minor findings resolved within the requested fix scope

1. PlayerManager now authorizes before storing a photo and deletes a newly stored file if subsequent validation/save fails. Tests first reproduced both unauthorized and invalid saves leaving files, then passed with no public orphan files.
2. The standalone Queue page now polls its current-session binding and keys the nested queue by that session. A test mounted the page before a session existed, started/check-in afterward, and verified refresh showed the new player without reloading the page.

Ruling: the original user instruction explicitly requires fixing verified problems. That authorization takes precedence over the execution skill's default deferral of minor findings. Both fixes were bounded and regression-tested; the cost is additional verification time, not a new product feature. No reported review finding remains deferred.

## Review exclusions and rulings

- Production HTTPS, scheduler uptime, backup restoration, and physical outdoor readability require the actual deployment target/device. Ruling: keep these as deployment verification requirements, not claims. Cost if wrong: target-specific operational or display problems could remain.
- Reviewer did not independently rerun all browser/MySQL checks. Ruling: rely on the implementer's recorded fresh executed commands for those results and describe the reviewer as a source reviewer. Cost if wrong: evidence would lack independent execution; commands and source tests are supplied for reproduction.
- Unsafe database-redirection reproduction was deliberately not attempted against real data. Ruling: verify fail-closed guards with a no-query sentinel and disposable fixtures only. Cost if wrong: an unmodeled configuration path could remain; every test/QA entry now checks its effective connection.

## Implementation rulings carried forward

- Use the initially empty requested directory on `build/pickle-geng`; no existing application/base branch required a separate worktree. Cost if wrong: less branch isolation, with no pre-existing application to overwrite.
- Use standard Composer PSR autoload because optimized classmap generation stalled locally. Cost if wrong: reduced autoload performance; deployment optimized generation remains a host check.
- Consolidate related plan tests into behavior-focused suites while preserving required scenarios. Cost if wrong: a missed scenario; the test-to-feature mapping and acceptance test make coverage reviewable.
- Use a control lock and operation savepoint to preserve expiration on rejected operations; report snapshot capture shares that lock. Cost if wrong: serialized community operations can contend under much larger workloads.
- Keep timestamp storage UTC with Asia/Manila input/display. Cost if wrong: integrations expecting application-local database timestamps would need conversion; none exist in Version 1.
- Keep this new repository's branch locally, as requested implementation in the current directory. There is no pre-existing merge base or configured remote. No merge, push, PR, public hosting, or further approval checkpoint is necessary for local delivery.
