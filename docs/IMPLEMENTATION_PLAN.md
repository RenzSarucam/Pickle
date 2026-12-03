# Pickle Geng Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver the complete approved Version 1 of Pickle Geng, with persistent attendance, fair court rotation, final scoring, statistics, and XLSX reporting.

**Architecture:** One Laravel application with focused Livewire components and Eloquent models. Transaction-owning services serialize session operations; pure scoring and shuffle services expose deterministic test surfaces. Completed games are the sole competitive statistics source.

**Tech Stack:** Laravel 12, compatible stable Livewire, PHP 8.2+, Tailwind CSS, Alpine.js, MySQL/InnoDB, Chart.js, PhpSpreadsheet or a compatible supported XLSX writer, Vite, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-03-pickle-geng-design.md`, approved December 3, 2026. `docs/PRD.md` remains the full authoritative feature and acceptance checklist.

**Status:** User approved the plan and Native execution on December 3, 2026: "i approveed native". Implementation and verification are recorded in IMPLEMENTATION_STATUS and EXECUTION_LEDGER; one fresh final review is required.

## Global Constraints

- Build in `D:\RenzProject\Pickle`; preserve the existing approved design, PRD, status document, and glossary.
- APP_NAME="Pickle Geng"; tagline "Play. Shuffle. Repeat.".
- Laravel 12 for installed PHP 8.2 compatibility; resolve stable compatible dependencies and retain lockfiles. Never ignore platform requirements.
- Store timestamp instants in UTC; input/display timezone Asia/Manila. Use Monday-based weeks and UTC half-open ranges derived from Manila calendar boundaries.
- No React, Vue, separate frontend framework, WebSockets, public user registration, or player accounts.
- Doubles only, four unique players per court, two per team; 1–5 manual skill stars, targets 11/15/21, court maximum 50.
- Default session: 3 courts, 180 minutes, target 11, win-by-two enabled, balanced shuffle, automatic court names.
- Similar shuffle window 12 and forced inclusion after two bypasses. Fairness overrides skill matching.
- One active or closing session; unique active player/session and court reservations; consistent lock ordering; database-authoritative state.
- No fabricate scores, historical records, successful tests, visual inspection, or operational data. Development fixtures are explicit and production-prohibited.
- No destructive commands against user databases, no migrate:fresh, no credentials in source control, no global machine changes.
- Dark palette and light palette exactly as PRD; Inter; lime/white wordmark; explicit Team A/Team B labels; reduced motion; minimum 44px targets.
- Complete all Version 1 features. Verify phases before dependent phases. Keep `docs/IMPLEMENTATION_STATUS.md` accurate after every verification run.
- No publishing to Sites: its supported runtime cannot host the required PHP/MySQL application. Supply conventional PHP hosting instructions.
- PHPUnit commands below assume necessary project-local PHP extensions are enabled; if installed PHP lacks GD, use a workspace-local PHP configuration loading the existing DLL. Composer, tests, Artisan, and the local server must use the same configuration.
- Initialize Git only if still absent, preserve any user-created work, and use focused local commits after successful task verification when Git identity/configuration permits. Do not push or create a remote.

## Review Focus

1. A stale browser action arriving at expiration must persist Closing/Completed while rejecting the action, rather than roll expiration back. Task 7 pins this behavior.
2. Two staff submitting the same result or activating different drafts simultaneously must create one result/rotation and one current session. Tasks 6 and 14 exercise process-level MySQL races.
3. Checkout/rest/archiving during an assignment must preserve unaffected players' original queue priority and never change an ongoing game's participants. Tasks 4 and 8 pin this behavior.
4. A score correction and a Manila-midnight date filter must produce consistent profile, leaderboard, and export values. Tasks 10 and 11 pin both boundaries.
5. Livewire requests forged after staff deactivation or with another session's IDs must be rejected server-side. Tasks 3 and 14 exercise both conditions.

## File and interface map

- `app/Models/`: User, Player, OpenPlaySession, SessionPlayer, AttendanceLog, Court, GameMatch, MatchPlayer, PlayerQueue, ActiveMatchAssignment, ActiveCourtMatch, MatchResultAudit, Setting, UserPreference, SessionControl. `GameMatch` maps to `matches`; PHP reserves the word `match`.
- `app/Services/`: transaction, lifecycle, attendance, queue, shuffle, court assignment, match, score validation, timer, statistics, leaderboard, and export operations. Business rules belong here, not Blade.
- `app/Data/StatisticsFilter.php`: immutable validated date/session filter shared by reads and exports.
- `app/Support/RandomSource.php` and `NativeRandomSource.php`: only required behavioral seam for reproducible shuffling.
- `app/Policies/`: PlayerPolicy, OpenPlaySessionPolicy, GameMatchPolicy, UserPolicy; global settings/export authorization through explicit abilities.
- `app/Livewire/`: separate page and form components for players, sessions, courts/results, queue, rankings, statistics, histories, and settings.
- `app/Http/Controllers/`: session authentication and file download endpoints only.
- `resources/views/components/`: layout, navigation, court/queue/podium, controls, status, and accessible dialog primitives.
- `resources/css/app.css`, `resources/js/app.js`: semantic theme tokens, responsive layout, Chart.js integration, countdown, and modest feedback.
- `tests/Unit/`: pure scoring, shuffle, and ranking logic. `tests/Feature/`: real service/persistence, authorization, Livewire, and downloads. `tests/Concurrency/`: MySQL-only multiple-process races.

Public operation methods accept persisted IDs and the acting `User`; do not trust hydrated UI models or client-provided role/status. Private locked helpers accept the transaction's locked `OpenPlaySession`. Expected business-rule failures use Laravel validation errors; unauthorized actions use authorization exceptions. Public read services accept validated filters.

## Task 1: Runnable foundation and isolated verification environment

**Files:** Create Laravel skeleton at root without overwriting existing files; `composer.json`, `package.json`, `vite.config.js`, `.gitignore`, `.env.example`, `phpunit.xml`, `config/pickle.php`, `tools/php/` configuration/bootstrap helpers, `tests/Feature/HealthTest.php`, `compose.yaml` if Docker is usable, `docs/TESTING.md`.

**Interfaces:** Produces a bootable Laravel 12 application, `config('pickle.display_timezone') === 'Asia/Manila'`, and a reproducible PHP/Composer/Node invocation. Test database never points at application data.

- [ ] Scaffold in a temporary workspace directory if Laravel's installer requires an empty destination; merge only new skeleton files into root, preserving the existing four documentation files.
- [ ] Resolve stable Laravel/Livewire/Tailwind/Vite/Chart.js/icon/font/XLSX dependencies. Verify published package requirements and Composer platform checks; use project-local GD configuration where needed. Do not install alternative frontend frameworks.
- [ ] Configure UTC storage, Manila display, APP_NAME, SQLite isolated fast tests, database-backed production sessions, excluded local secrets, and an explicit MySQL test connection. Use `npm.cmd` on this host.
- [ ] Add `HealthTest::test_application_boots` asserting the health route returns 200 and the two timezone configuration values have the specified separation.
- [ ] Run `php artisan test --filter=HealthTest`; expected no failures. Run `npm.cmd run build`; expected Vite manifest and built assets. Record exact command prefixes needed for local PHP extensions.
- [ ] Probe safe database options: Docker engine if it becomes available, otherwise a portable workspace-owned MySQL installation on an unused local port. Do not reuse XAMPP data or guess credentials. Initialize only a newly created empty data directory. If provisioning is unavailable, retain MySQL test tooling and record the blocker while proceeding with independent implementation.
- [ ] Commit foundation and evidence if Git is available and configured.

## Task 2: Schema, models, constraints, and fixtures

**Files:** `database/migrations/*_create_pickle_domain_tables.php`, role migration for users, all models in the map, model factories, `database/seeders/DatabaseSeeder.php`, `tests/Feature/SchemaTest.php`, `docs/DATABASE_SCHEMA.md`.

**Interfaces:** Model attributes and relationships match PRD section 21 exactly. Session statuses: draft/active/closing/completed/cancelled. Match statuses: assigned/in_progress/completed/cancelled/abandoned. Membership statuses: waiting/assigned/playing/resting/checked_out.

- [ ] Write SchemaTest assertions that duplicate membership, queue entry, match player, team/position slot, active player reservation, and active court reservation cause database constraint violations. Test historical foreign-key deletion is rejected and archived players remain queryable in history.
- [ ] Run `php artisan test --filter=SchemaTest`; confirm missing schema/models fail before implementation.
- [ ] Create all 15 domain tables, appropriate framework tables, indexes, foreign keys, guarded/fillable attributes, casts, relationships, factories, and the singleton control row. Preserve notes, attendance timestamps, match snapshots, queue timestamps and bypass counts.
- [ ] Make default DatabaseSeeder safe and free of operational/demo records. Do not create staff credentials in seeders.
- [ ] Run `php artisan test --filter=SchemaTest`; require all cases pass on SQLite and, when available, MySQL. Use ordinary migrations against new isolated databases only.
- [ ] Document schema and commit verified changes.

## Task 3: Staff authentication, policies, and administrator bootstrap

**Files:** `app/Http/Controllers/Auth/SessionController.php`, `app/Http/Middleware/EnsureActiveUser.php`, `app/Policies/*Policy.php`, `app/Console/Commands/CreateAdministrator.php`, auth routes/views, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `tests/Feature/AuthenticationTest.php`, `tests/Feature/AuthorizationTest.php`.

**Interfaces:** Login route named `login`, POST logout named `logout`; `php artisan pickle:admin` creates initial admin interactively with hidden password input. Staff roles admin/facilitator; active flag required on each authenticated request. Policy abilities: viewAny/create/update/archive players; operate sessions; correct matches; manage users/settings; exportSession/exportAllTime/exportPlayer.

- [ ] Write tests for admin/facilitator login, invalid/inactive credentials, rate limiting, guest redirect, logout/session invalidation, no public registration route, facilitator denied protected actions, and a previously logged-in user denied after deactivation.
- [ ] Add administrator command tests: duplicate email rejected, password hashed, invalid input rejected, no default credentials.
- [ ] Run both test classes and record failing baseline.
- [ ] Implement session authentication with regeneration, CSRF, login throttling, active middleware, policies/gates, and administrator command. Enforce policies within domain operation entry points as well as UI controls.
- [ ] Run `php artisan test --filter='AuthenticationTest|AuthorizationTest'`; expected zero failures.
- [ ] Commit verified authentication foundation.

## Task 4: Permanent players and attendance primitives

**Files:** `app/Services/PlayerService.php`, `AttendanceService.php`, `QueueService.php`, `SessionTransaction.php`, `app/Livewire/Players/PlayerManager.php`, `PlayerForm.php`, associated views, `tests/Feature/PlayerTest.php`, `AttendanceTest.php`.

**Interfaces:** `PlayerService::create(array $input, User $actor): Player`, `update(int $playerId, array $input, User $actor): Player`, `archive(int $playerId, User $actor): void`. `AttendanceService::checkIn(int $sessionId, array $playerIds, User $actor): void`, `checkOut(int $sessionId, int $playerId, User $actor): void`, `rest(...)`, `resume(...)`. `SessionTransaction::run(int $sessionId, Closure $operation): mixed` acquires control/session locks in canonical order and commits expiration before returning action rejection; locked operation helpers are internal to these services.

- [ ] Write player tests for required name, rating 1–5, optional nickname/notes/photo, duplicate-name warning without rejection, admin-only updates/archive, archived-history preservation, and no archive during active attendance.
- [ ] Write attendance tests for 18-player bulk check-in, duplicate prevention, repeated checkout/check-in retaining one membership and multiple event rows, archived exclusion, return behind existing waiters, waiting checkout, and resting exclusion.
- [ ] Run test classes and record expected missing behavior failures.
- [ ] Implement directory search/skill/archive filters and pagination, accessible interactive stars, registration/edit forms, secure MIME/size/dimension-bounded JPEG/PNG/WebP uploads, and player service policies. Store only generated file names on a public image disk.
- [ ] Implement queue and attendance primitives under session locks; assigned/playing checkout/rest behavior is completed in Task 8 before its UI is exposed. Membership creation records initial and latest check-in timestamps; attendance logs record actor and UTC time.
- [ ] Run `php artisan test --filter='PlayerTest|AttendanceTest'`; require tested primitives pass. Commit changes.

## Task 5: Pure scoring and controllable shuffle engines

**Files:** `app/Services/ScoreValidationService.php`, `ShuffleService.php`, `app/Support/RandomSource.php`, `NativeRandomSource.php`, `tests/Unit/ScoreValidationTest.php`, `ShuffleTest.php`, `docs/SCORING_RULES.md`, `docs/SHUFFLE_ALGORITHM.md`.

**Interfaces:** `ScoreValidationService::winner(int $scoreA, int $scoreB, int $target, bool $winByTwo, ?int $cap, bool $capAllowsOne): string` returns A/B or throws ValidationException. Validate integer input before typed invocation. `ShuffleService::select(array $orderedCandidates, string $mode): array` returns four candidate records or empty; `pair(array $four, string $mode, array $completedHistory): array` returns A/B arrays with two candidates each. RandomSource exposes `shuffle(array $items): array` and `choose(array $items): mixed` with deterministic test adapter.

- [ ] Write data-driven score tests accepting 11–0, 11–7, 11–9, 12–10, 15–13 and rejecting 10–8, 11–10, 12–9, 15–12, ties, negative/decimal/noninteger inputs. Include both winners, targets 15/21, no-win-by-two, strict caps, explicit one-point cap wins, and scores whose preceding score had already ended the game.
- [ ] Write shuffle tests for oldest-four random selection, minimum balanced difference on stars 5/1/4/2, repeated teammate/opponent tiebreaks, equivalent randomized options, oldest inclusion in similar mode, and bypass threshold two forcing selection. Test fewer than four yields no selection.
- [ ] Run `php artisan test --filter='ScoreValidationTest|ShuffleTest'`; confirm red.
- [ ] Implement pure engines and inject random source. Service callers own queue eligibility/order and persist bypass changes; pure selection never silently edits persistence. Document the bounded window of 12 and fairness tradeoff.
- [ ] Run those unit tests; require no failures. Commit engines and documentation.

## Task 6: Session lifecycle and transactional court assignments

**Files:** `app/Services/OpenPlaySessionService.php`, `CourtAssignmentService.php`, `SessionTimerService.php`, transaction coordination updates, `app/Livewire/Sessions/SessionCreator.php`, session form view, `tests/Feature/SessionTest.php`, `CourtAssignmentTest.php`.

**Interfaces:** `OpenPlaySessionService::create(array $input, User $actor): OpenPlaySession`, `activate(int $sessionId, User $actor): void`, `cancel(int $sessionId, User $actor): void`, `addCourt(int $sessionId, ?string $name, User $actor): Court`, `disableCourt(int $courtId, User $actor): void`. `CourtAssignmentService::assign(int $sessionId, User $actor): void` enables auto assignment and fills idle courts. Internal `fillLocked(OpenPlaySession $session): void` requires the session lock. `SessionTimerService::reconcileLocked(OpenPlaySession $session): void` owns idempotent expiration/finalization inside that lock.

- [ ] Write session tests for defaults, Manila scheduled input conversion, preserved scheduled vs actual start, 1–50 courts/custom names, invalid target/cap/duration rejection, draft cancellation, and second active/closing session rejection.
- [ ] Write assignment matrix tests: 18/3 => 12 assigned + 6 waiting; 20/3 => 12 + 8; 16/4 => 16 + 0; 3/1 => 0 + 3. Assert exactly four unique participants, two per team, one active match/court, unique player reservations, scoring/star snapshots, and removal from queue.
- [ ] Add tests that repeated assign leaves active courts intact; archived/resting/checked-out/playing/assigned players are excluded; added idle court fills; busy court cannot be disabled; queue ties use fewer session games.
- [ ] Run `php artisan test --filter='SessionTest|CourtAssignmentTest'`; capture red.
- [ ] Implement operations under consistent session-control/session/court/match/member/queue lock order. Allocate game numbers under session lock. Automatic filling runs only after initial assign enables it and only while active/unexpired. Eager-load candidate skill/history data; avoid per-player queries.
- [ ] Run both feature classes and existing engine tests. Commit only after zero failures; add activation/assignment race scenarios to Task 14's MySQL harness.

## Task 7: Matches, result transactions, authoritative expiration

**Files:** `app/Services/MatchService.php`, `SessionTimerService.php`, lifecycle/transaction updates, `app/Console/Commands/ReconcileSessions.php`, `routes/console.php`, `tests/Feature/MatchResultTest.php`, `SessionTimerTest.php`.

**Interfaces:** `MatchService::start(int $matchId, User $actor): void`, `complete(int $matchId, int $scoreA, int $scoreB, User $actor): void`, `correct(int $matchId, int $scoreA, int $scoreB, string $reason, User $actor): void`, `abandon(int $matchId, string $reason, User $actor): void`. `OpenPlaySessionService::close(int $sessionId, User $actor): void`, `extend(int $sessionId, int $minutes, User $actor): void`. `SessionTimerService::reconcile(int $sessionId): void` usable by command `pickle:reconcile-sessions`, scheduled every minute.

- [ ] Write acceptance-domain test: 18 players/three courts; start matches; complete court 1 at 11–7; assert winners/losers/scores/duration; next four older waiters assigned there; other two match IDs unchanged; finished players join behind waiters; repeat submit creates no second result/rotation.
- [ ] Add result snapshot tests, cancelled/abandoned exclusion, admin-only correction with old/new audit and reason, correction changing ranking without assignment changes, and no player edits after start.
- [ ] Write frozen-clock timer tests: refresh/read preserves end; exact-zero stale start/assign/check-in rejected but expiration persists; unstarted assignments released; existing game may complete; no ongoing games finalizes; extension of active/closing works; completed session cannot extend; closing prevents another activation.
- [ ] Run `php artisan test --filter='MatchResultTest|SessionTimerTest'`; capture red.
- [ ] Implement idempotent reconciliation and transaction completion: persist expiration independently of action rejection, validate snapshot, release reservations, process flags, queue, refill, commit. Use no denormalized win/loss counters. Close/finalize with preserved attendance events; configure scheduler.
- [ ] Run these tests plus assignment tests; require zero failures. Commit.

## Task 8: Safe swaps, cancellation, rest, and emergency withdrawal

**Files:** `CourtAssignmentService.php`, `AttendanceService.php`, `MatchService.php`, `tests/Feature/PlayerSwapTest.php`, `AttendanceTransitionTest.php`.

**Interfaces:** `CourtAssignmentService::swap(int $firstParticipantId, int $secondPlayerId, User $actor): void` resolves the second player's assigned/waiting state in the same session. `cancel(int $matchId, string $reason, User $actor): void`; `reshuffle(int $sessionId, array $matchIds, User $actor): void`. Attendance interfaces remain Task 4's methods; playing actions set after-game flags.

- [ ] Write tests for teammate/opponent/cross-court swaps, waiting replacement, correct slots/reservations/skill snapshots, original queue priority restoration, same-player rejection, wrong-session IDs, and rollback on invalid second court.
- [ ] Write tests for assigned checkout/rest cancelling safely and restoring unaffected waiters, finish-then-checkout, finish-then-rest, checkout taking precedence, return-from-rest at back, and emergency abandonment preserving scoreless history. Ensure no participant mutation after game start.
- [ ] Run `php artisan test --filter='PlayerSwapTest|AttendanceTransitionTest'`; capture red.
- [ ] Implement all changes within canonical locks; use safe transactional replacement of slot-constrained participant rows. Audit cancellation/abandonment reason. Prevent automatic refill from immediately undoing the intended checkout/rest.
- [ ] Run both classes and rotation tests. Commit verified behavior.

## Task 9: Operational dashboard and complete live session interface

**Files:** `resources/views/components/layouts/app.blade.php`, navigation/control/dialog partials, `resources/css/app.css`, `resources/js/app.js`, `app/Livewire/Dashboard.php`, `OpenPlayManager.php`, `CourtCard.php`, `WaitingQueue.php`, `PlayerCheckIn.php`, `PlayerSwapModal.php`, `MatchResultModal.php`, `SessionCountdown.php`, associated views, `tests/Feature/Livewire/OpenPlayUiTest.php`.

**Interfaces:** Authenticated page routes dashboard `/`, open play `/open-play`, players `/players`, queue `/waiting-queue`. Operational components call the Task 4–8 services; computed view data uses eager loading. Poll at four seconds without resetting active forms. Countdown receives persisted start/end and server current time.

- [ ] Add Livewire tests for session creation/start, bulk/quick check-in, initial shuffle, start game, final-score validation/error display and successful completion, swap, cancel/abandon reason, extend/end confirmation, and forged facilitator/admin-only actions.
- [ ] Run `php artisan test --filter=OpenPlayUiTest`; capture missing component/action failures.
- [ ] Implement the approved navy/lime interface with Inter, wordmark, sidebar, mobile bottom navigation/More, theme toggle/profile/logout, counts, countdown/progress/warnings, court team stars/totals/status/game duration, full actionable queue and projected groups. Load no fake live records.
- [ ] Expose every authorized operation, including court addition/disable, quick registration, rest/resume, checkout-after-game, waiting swaps, reshuffle, score correction links for admins, and session lifecycle. Disable repeated submissions with visible loading feedback; refresh immediately after mutation.
- [ ] Implement accessible dialogs with focus management and restoration, visible labels/errors, named icon controls, toast live region, reduced motion, mobile safe-area spacing, keyboard navigation, and no page overflow. Provide useful empty states with real summaries.
- [ ] Run Livewire tests and `npm.cmd run build`. Record actual rendering inspection in Task 14; do not infer visual quality from build success. Commit.

## Task 10: Shared statistics, ranked podium, and player profiles

**Files:** `app/Data/StatisticsFilter.php`, `app/Services/StatisticsService.php`, `LeaderboardService.php`, `app/Livewire/Leaderboard.php`, `PlayerStatistics.php`, `Statistics.php`, views/chart integration, `tests/Feature/StatisticsTest.php`, `LeaderboardTest.php`.

**Interfaces:** `StatisticsFilter::fromInput(array $input): self` supports current_session/today/weekly/monthly/all_time/custom with optional sessionId/from/to and UTC bounds. `StatisticsService::players(StatisticsFilter $filter): Collection` returns per-player result records with PRD metrics. `LeaderboardService::rank(StatisticsFilter $filter): Collection` returns nonzero-game records with shared competition ranks. `StatisticsService::player(int $playerId, StatisticsFilter $filter): array` returns profile totals, attendance, game history and chart series.

- [ ] Write fixtures/assertions for wins/losses/team points/differential/percentage, zero-game safety, current/longest streak, averages, distinct attendance including sessions without games, cancelled/abandoned exclusion, and correction reflecting immediately.
- [ ] Write rankings tests: wins first, exact ratio second, differential third; tied records share ranks 1/1/3; skill stars irrelevant; zero-game players unranked; deterministic display ordering; all tied first-place players shown honestly on podium.
- [ ] Add Manila date-boundary fixtures on both sides of UTC 16:00, Monday week/month transitions, custom inclusive end date, and invalid/reversed custom-range rejection. Pin consistency of profile/rank values after a correction.
- [ ] Run `php artisan test --filter='StatisticsTest|LeaderboardTest'`; capture red.
- [ ] Implement shared queries/aggregates with bounded eager loading, all required filters, profile statistics/attendance/recent games, Chart.js win/loss doughnut and trend with text equivalents, second/first/third podium and ranking table. Avoid floating-point equality for competitive ratio ties.
- [ ] Run tests and production build; commit.

## Task 11: History and actual XLSX exports

**Files:** `app/Services/ReportExportService.php`, `app/Http/Controllers/ReportDownloadController.php`, `app/Livewire/SessionHistory.php`, `SessionDetails.php`, `GameHistory.php`, views, export routes, `tests/Feature/HistoryTest.php`, `ReportExportTest.php`.

**Interfaces:** `ReportExportService::session(int $sessionId, User $actor): string`, `leaderboard(StatisticsFilter $filter, User $actor): string`, `player(int $playerId, StatisticsFilter $filter, User $actor): string` produce temporary XLSX paths. Download responses remove temporary files after delivery. Session filename `Pickle_Geng_Session_YYYY-MM-DD.xlsx`.

- [ ] Write history tests for search/date/status/session filters, pagination, cancelled/abandoned visibility, session detail attendance/assignments/results/final podium, and access restrictions.
- [ ] Write export tests checking ZIP/XLSX structure, five exact session worksheet names, real fixture data, bold headers/frozen row/column widths, string typing for names beginning with =,+,-,@, numeric metrics, correct Manila dates, and unauthorized downloads rejected. Ensure corrected results match displayed statistics.
- [ ] Run `php artisan test --filter='HistoryTest|ReportExportTest'`; capture red.
- [ ] Implement session/game histories and report downloads using Task 10's shared filters/aggregates; preserve noncompleted statuses honestly. Use a supported XLSX library with real text cell typing and no formula interpretation of untrusted strings.
- [ ] Run tests, reopen generated workbook with library to verify content/styles, and build assets. Commit.

## Task 12: Settings, facilitator accounts, and persistent preferences

**Files:** `app/Services/SettingsService.php`, `StaffAccountService.php`, `app/Livewire/SettingsManager.php`, views, `tests/Feature/SettingsTest.php`.

**Interfaces:** `StaffAccountService::save(?int $userId, array $input, User $actor): User`, `setActive(int $userId, bool $active, User $actor): void`. `SettingsService::saveDefaults(array $input, User $actor): void`, `saveLogo(UploadedFile $file, User $actor): string`, `setTheme(string $theme, User $actor): void`.

- [ ] Write tests for facilitator creation/updates with hashed passwords and unique validated email, inactive rejection on existing session, admin-only staff/global-settings control, no self-deactivation/last-admin deactivation, constrained upload rejection, valid logo replacement, and per-user theme persistence.
- [ ] Run `php artisan test --filter=SettingsTest`; capture red.
- [ ] Implement settings defaults with the same validation as session creation. Apply saved defaults to new forms without altering historical matches. Implement safe logo upload and dark/light preference backed by user_preferences and local storage for first paint; allow both roles to change their own theme.
- [ ] Run settings/auth tests and production build. Commit.

## Task 13: Explicit development demo and complete operating documentation

**Files:** `database/seeders/DemoSeeder.php`, optional `app/Console/Commands/CreateDemo.php`, `AGENTS.md`, `README.md`, `docs/ARCHITECTURE.md`, `DESIGN_SYSTEM.md`, `USER_GUIDE.md`, updates to schema/scoring/shuffle/testing/status docs, `tests/Feature/DemoSeederTest.php`.

**Interfaces:** Opt-in `php artisan db:seed --class=DemoSeeder` or `pickle:demo` refuses production. Creates 24 fictional players, completed historical sessions/legal results, plus a clearly named development session with 18 attendees, three courts, 180 minutes, target 11, balanced mode. No seeded login password; reuse interactive admin setup.

- [ ] Write test for production refusal with no writes and correct development fixture counts/rules/statistics.
- [ ] Run `php artisan test --filter=DemoSeederTest`; capture red.
- [ ] Implement idempotent explicit demo generation through domain operations or equivalent validated factories, with no production default-seeder calls.
- [ ] Read writing-for-agents before creating AGENTS.md. Include overview, stack, scope, skill roles, conventions, invariants, locks, UTC/Manila handling, security, test/build commands, and design requirements. Preserve any instructions added by the user meanwhile.
- [ ] Write README commands for Composer/PHP configuration, environment/secrets, MySQL database setup, migrations, storage link, interactive admin, Vite build/dev, Artisan serve, scheduler every minute, PHPUnit/MySQL races, deployment to public/ with HTTPS, supported runtime upgrade, cache commands, backups and restoration including uploads.
- [ ] Write user guide for all operational flows, corrections, abandonment, timer extensions, reports, staff, themes, and logo; document demo isolation. Reconcile all docs against implemented names and commands.
- [ ] Run fixture tests and all documented available commands in a disposable environment; record limitations. Commit.

## Task 14: MySQL races, complete acceptance, security and browser QA

**Files:** `tests/Concurrency/SessionConcurrencyTest.php`, `AssignmentConcurrencyTest.php`, `ResultConcurrencyTest.php`, `SwapConcurrencyTest.php`, `tests/Support/concurrent-action.php`, `phpunit.mysql.xml`, `tests/Feature/AcceptanceWorkflowTest.php`, `docs/QA_REPORT.md`, screenshots under an ignored local artifact folder, fixes in owning files.

**Interfaces:** Race worker receives action/fixture IDs through controlled input, boots the test application on an isolated MySQL database, signals readiness, and runs one service operation on a separate process/connection. Parent barriers launch simultaneous operations and inspect persisted data after all workers exit. This suite must refuse non-MySQL drivers and unsafe/non-test database names.

- [ ] Add the full 28-step acceptance test, with frozen time to trigger zero and ongoing-game completion; assert final podium, attendance/history, persisted reload state, and authorized XLSX response.
- [ ] Add races for two draft activations, simultaneous assignments on the same court, duplicate result submissions, and cross-court swap vs start. Assert one current session, no duplicate reservations/participants/court matches, and exactly one completion/rotation. Run on actual MySQL; if unavailable, leave explicitly unexecuted rather than silently passing/skipping as verified.
- [ ] Run `php artisan test` and the MySQL suite. Fix failures using systematic-debugging and re-run affected tests. Run `composer check-platform-reqs`, `composer audit`, `npm.cmd audit`, and `npm.cmd run build`; assess and document observed findings without suppressing platform/security requirements.
- [ ] Follow the browser skill's complete bootstrap/discovery procedure. If its tool remains unavailable, report the missing JavaScript execution tool before selecting an available supported fallback. Inspect actual rendered major pages in both themes at 375, 390, 768, 1024, 1440, and 1920 pixels, including populated and empty views, modals, errors, chart rendering, keyboard focus, controls, theme persistence, mobile More navigation, and overflow.
- [ ] Check color contrast, outdoor readability, accessible form errors, 44px targets, dialog focus/escape, loading states, and no form resets from polling. Fix observed layout/interaction defects and recheck affected widths/states. Apply Taste/UI/UX guidance within approved operational-layout constraints; report incompatible marketing-only checks rather than altering the app to satisfy them.
- [ ] Record every executed command, result, database/version, inspected page/theme/width, and remaining blocker in QA_REPORT and IMPLEMENTATION_STATUS. Do not claim deployment or visual verification based on HTTP/compile success.

## Task 15: Independent final review, remediation, and handoff

**Files:** fixes in owning files; final updates to `README.md`, `docs/IMPLEMENTATION_STATUS.md`, `docs/QA_REPORT.md`, and this checklist.

**Interfaces:** Final review uses approved spec + PRD + plan + repository diff and executed evidence. A completion claim requires the implementation and evidence to cover each acceptance requirement.

- [ ] Apply requesting-code-review. With Native execution, dispatch one fresh reviewer after implementation; ask for correctness, security, scope, concurrency, maintainability, and user-workflow findings with concrete file references.
- [ ] Evaluate review findings against actual behavior; fix confirmed defects using targeted failing tests and re-run affected checks. Preserve unresolved findings honestly if external tools prevent verification.
- [ ] Apply verification-before-completion and run final relevant tests/build after the last code changes. Ensure no .env/credentials/runtime data are tracked and no fake data loads by default.
- [ ] Update the requirement-to-test/inspection mapping and phase checklist. Mark a phase verified only with actual evidence; distinguish implementation from unavailable external verification.
- [ ] Provide final report: skills applied, features/files/migrations, executed test counts/results, actual visual results, exact installation/startup/admin commands, scheduler/deployment/backup instructions, and known limitations. Leave the application ready for local use; deployment needs a configured compatible host.

## Plan self-review

- PRD sections 1–7 and 24 map to Tasks 1–3, 9, 12–15; sections 8–16 map to Tasks 4–9; sections 17–20 map to Tasks 9–11; sections 21–23 map to Tasks 2, 10–11; sections 25–31 map to Tasks 13–15 and each task's tests.
- Every approved Version 1 capability has an owning task; no out-of-scope platform or product feature was introduced.
- The five Review Focus cases have explicit tests in their owning tasks.
- Shared class/method names above are stable across dependent tasks. GameMatch avoids PHP's reserved class name. UTC instants and Manila calendar dates remain separate.
- One plan is appropriate: these phases share the same session/attendance/match invariants and must deliver one integrated application.

## Execution checkpoint

The approved design is recorded. The installed writing-plans skill separately requires review of this concrete plan and selection of Native or Subagent-driven execution before implementation. Recommend Native for tightly connected services and fewer context handoffs, with a fresh independent final reviewer. No product scaffolding or dependency installation was performed while writing this plan.
