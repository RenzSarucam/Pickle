# Pickle Geng — application design

Status: approved by the user on December 3, 2026: "yes i approved".
Builder review: fresh reviewer compared this design with the PRD and reported "nothing important left" on December 3, 2026.
Date: December 3, 2026 (Australia/Perth).
Product: sports operations software. Tagline: Play. Shuffle. Repeat.

## Intent and authoritative requirements

Build the complete Version 1 application in `D:\RenzProject\Pickle`. Facilitators need to run recreational doubles sessions, manage attendance, assign courts fairly, record final results, and report outcomes. The pasted master development prompt, preserved in `docs/PRD.md`, is authoritative. This design resolves implementation details without reducing that scope.

Success means the full 28-step acceptance scenario works against persisted data: 18 checked-in players, three courts, 12 assignments, six waiting players, independent court rotation after an 11–7 result, honest statistics, expiration, finalization, and actual XLSX export.

No tournaments, reservations, payments, subscriptions, social features, player login accounts, point-by-point scoring, technical skill assessments, or external ratings. No fake operational data or nonfunctional feature controls. Demo records are opt-in and development-only.

## Inspection and constraints

- Workspace was empty. No existing application, Git repository, or applicable ancestor `AGENTS.md` was found.
- Available: PHP 8.2.12, Composer 2.10.2, Node 24.15.0, npm 11.12.1 through `npm.cmd`, Python 3.12, Git, and Docker executable.
- PHP has PDO MySQL/SQLite, fileinfo, mbstring, XML, DOM, curl, and ZIP. GD is absent; image processing packages that require it must not be assumed available.
- The `mysql` executable is MariaDB 10.4.32, not a verified MySQL server. Nothing was listening on port 3306 during inspection. Docker CLI cannot connect: its engine pipe is absent, and reading its configuration was denied. Database credentials are unverified.
- PowerShell blocks `npm.ps1`; use `npm.cmd` without changing machine execution policy.
- Sites hosting supports static output or Cloudflare Worker JavaScript, not the requested PHP/MySQL runtime. Implement locally and document conventional Laravel hosting. Do not replace the requested stack to fit Sites.
- Browser skill is installed. Its required JavaScript execution tool was not exposed by tool discovery. Browser verification remains pending; use its documented discovery/fallback procedure before declaring it unavailable.
- Do not change machine PHP, database installations, existing databases, or global settings without authorization. Dependencies and any portable tools belong to the workspace or approved temporary storage.

## Approach

Use a single Laravel application: Blade and focused Livewire components, Tailwind, Alpine, Vite, MySQL, Chart.js, and a compatible XLSX writer. Laravel session authentication is sufficient for two staff roles.

A separate frontend/API would add authentication and state synchronization work and conflicts with the requested stack. A static prototype cannot meet persistence, authorization, or concurrency requirements. Microservices have no useful operational benefit for this one-community workflow.

Proposed compatibility choice: Laravel 12 on installed PHP 8.2. Resolve and lock a stable Livewire version and compatible frontend/export dependencies through their published requirements and Composer. Do not bypass platform requirements. Laravel 12 receives security fixes until February 24, 2027; deployment documentation must call out the short remaining support window and recommend a supported PHP patch release and a planned Laravel 13/PHP upgrade. Source: https://laravel.com/php/docs/13.x/releases.

Prefer a workspace-owned MySQL 8.4 Docker database for development and a separate testing database, provided Docker runs. Use generated local credentials excluded from source control. Do not connect to or alter an existing user database by guessing credentials. SQLite may accelerate tests but cannot establish MySQL locking correctness. If MySQL cannot run, report concurrency testing as blocked, not passed.

## Domain and persistence

Keep permanent players separate from staff users. Skill stars are manually assigned ability, never competitive ranking points. A session owns courts, attendance membership, attendance events, games, and one shared queue. An assignment reserves four players and one court before a game starts. Completed games alone contribute competitive results.

Create all 15 core domain tables specified in the PRD, with the requested columns and constraints: users, players, open_play_sessions, session_players, attendance_logs, courts, matches, match_players, player_queue, active_match_assignments, active_court_matches, match_result_audits, settings, user_preferences, and session_control. Add Laravel framework tables as needed. Use Eloquent relationships, factories, explicit casts, bounded validation, indexes, and foreign keys. Use InnoDB for MySQL.

Foreign keys restrict destructive deletion of historical entities. Archive players, preserve match participants, scoring snapshots, skill snapshots, and attendance events. Scope all action targets to their session. Validate current eligibility inside the transaction even if the interface previously showed an action as available.

The singleton session_control row serializes activation. Unique session/player assignments and unique active court matches are the final protection against duplicate reservations. Match participants also have unique player membership and unique team/position slots. Session game numbers are allocated under the session lock.

All timestamp instants are UTC. Asia/Manila is the application display and input timezone; session_date is a Manila calendar date. Convert local date filters to UTC half-open ranges. Use an explicit display timezone setting while keeping storage and database connections UTC.

## Transaction ownership and services

Public operation services own transactions and authorization checks. Focused helpers do not start unrelated transactions or acquire locks in a conflicting order. Lock order: session_control when needed, session, courts ordered by ID, matches ordered by ID, memberships ordered by player ID, queue rows ordered by player ID, then assignment rows. Every session mutation first locks the session, which serializes changes within it. Acquire all affected locks before changing a cross-court swap. Retry bounded deadlocks, with action-state checks making retries safe.

- OpenPlaySessionService: create drafts/courts, activate, cancel, extend, close, finalize.
- AttendanceService and QueueService: check-in/out, bulk attendance, rest requests, queue entry restoration, attendance events.
- ShuffleService: pure selection/pairing with injectable randomness and explicit history inputs.
- CourtAssignmentService: initial assignment, automatic filling, swaps, unstarted cancellation, court enable/disable.
- MatchService and ScoreValidationService: start, complete, abandon, validate, audited result correction.
- SessionTimerService: reconcile expiration and release unstarted assignments; usable from all mutation services and scheduler.
- StatisticsService and LeaderboardService: aggregate completed games using shared filters and ranking rules.
- ReportExportService: authorized, formatted, formula-safe actual XLSX output.

Use concrete classes and typed operation inputs. Introduce interfaces only where behavior actually varies, such as deterministic randomness for tests. Blade renders data; Livewire validates UI input and calls services. Avoid a universal controller or giant Livewire component.

## Session and attendance behavior

Lifecycle: draft, active, closing, completed; cancelled is terminal. At most one active or closing session. Starting stores actual started_at and computes operational scheduled_end_at from duration; scheduled_start_at remains the original plan. Cancel only a draft; close an active session to preserve ongoing games.

First check-in creates membership; subsequent check-ins reuse it and add attendance events. Only active directory players can check in. Queue timestamps are set on entering/reentering waiting status; returning players go behind existing waiting players. Duplicate active check-in is rejected. Bulk check-in is atomic, with duplicate selections deduplicated and invalid players reported.

Waiting checkout removes the queue row. Assigned checkout cancels that unstarted match, releases its reservations, restores unaffected players using their original queue timestamps, checks out the selected player, then fills eligible courts if enabled. Assigned rest uses the same safe release process. Playing checkout/rest sets an after-game flag. Emergency withdrawal requires abandoning the game with a reason; no score is invented and no competitive statistics are recorded.

On completion, checkout takes precedence over rest; all other eligible players join the back of the queue. Record the attendance event when checkout/rest actually takes effect. Closing sessions never refill courts. Finalization checks out remaining attendees, records those events, clears waiting/resting operational state, and stores ended_at after the last ongoing game resolves. Attendance history survives finalization.

Archive only when the player has no active session attendance or assignment; require checkout/resolution first. Facilitators may create players and assign their initial star rating. Only administrators edit existing player details, change ratings, or archive.

## Fair queue and shuffle rules

Order by queue entry timestamp ascending; equal timestamps use fewer completed session games, then a stable player ID. Select only waiting, active, nonresting, nonassigned players. Fairness wins over skill matching.

Random mode takes the oldest four before randomizing teams. Balanced mode takes the oldest four and evaluates all three team partitions. Minimize absolute star-total difference, then repeated teammate count, then repeated opponent count, then injected random tie-breaking.

Similar mode uses the first 12 eligible players as its bounded window. Always include the oldest player. Players bypassed twice are mandatory selections in queue order, filling remaining slots before skill similarity. Choose remaining players by distance from the oldest player's rating, then queue order. Increment bypass counts for earlier window players skipped by this selection; reset counts on selection. Pair selected players using the balanced pairing criterion. These window and threshold values are proposed defaults and will be documented and tested.

Initial Shuffle and Assign enables automatic filling. Thereafter, check-in, return from rest, cancellation/replacement, court addition, and completed games fill available courts whenever four players are eligible. Fill courts in court-number order; a just-freed court rotates independently while other courts' matches remain intact. Queue projection uses the same selection logic without consuming randomness or mutating bypass counts; label it as projected until assignment commits.

## Assigned games, swaps, and scoring

Every match has exactly two teams of two unique players. Snapshot scoring rules, shuffle mode, and participant stars at assignment. Store original queue timestamps for cancellation restoration. Start only an assigned match in an unexpired active session. Participant edits stop at start.

Swaps support teammates, opponents, assigned courts, and replacing an assigned player with a waiting player. Verify every affected game remains unstarted. Transfer team/position slots safely under uniqueness constraints using a transactional delete/reinsert of affected participant/reservation rows. A waiting replacement inherits its own original queue timestamp; the removed unplayed player regains their preserved queue priority. Reshuffling releases selected unstarted games and reassigns fairly; never touches playing games.

Final-score validation enforces nonnegative integers, no ties, target reached, and earliest possible legal game termination. Uncapped win-by-two: scores at target require a margin of at least two; above target require exactly two. Without win-by-two, winner equals target. A cap must be at least target, prohibits scores above it, and allows a one-point win only at the cap when explicitly enabled. For a strict two-point cap, reject games that reach the cap without a legal two-point margin; facilitators must abandon or correct the configured rule before starting a different game. Reject any result whose immediately preceding score would already have ended the game.

Completion locks session and match, reconciles expiry, requires in_progress, validates the match snapshot, writes result/time/duration/submitting user, releases court/player reservations, processes after-game flags, queues eligible players, and fills courts in the same transaction. Repeated submission is rejected without a second rotation. Ended games cannot be restarted.

Only administrators correct completed results. Require a reason, lock the game, validate against its snapshot, audit old/new scores and winners, then update the completed result. Statistics derive from current completed records, so no rotation or attendance action occurs on correction. Cancellation and abandonment preserve records but never contribute scores to rankings.

## Timer and expiration

Persist authoritative operational end time. Alpine renders a countdown using a server-time offset and resynchronizes on roughly four-second Livewire polling. Warn at 30, 15, and five minutes and at closing. Render elapsed, remaining, progress, actual start, and end times.

Every relevant action reconciles expiration before it proceeds. Expiration changes active to closing, cancels/releases unstarted games, stops new assignment/start, and lets in-progress games finish. The scheduled reconciliation command runs every minute as a backup. Reconciliation must commit expiration even when the attempted action is rejected; do not roll it back with a validation exception. Finalize when no ongoing matches remain.

Allow 15/30/60/custom-minute extensions for active or closing sessions that still have ongoing games. Extending closing back to active reacquires the active-session constraint and derives the new end from max(previous end, current time) plus extension. Never reopen completed or cancelled sessions. Manual end enters closing immediately and follows the same release/finalization rules.

## Statistics, history, and exports

Aggregate games, wins, losses, percentages, team points for/against, differential, current/longest win streak, distinct sessions attended, averages, match duration, and rank. Sessions attended derives from attendance events, including sessions without completed games; competitive metrics derive only from completed matches. Team points are credited to each teammate and labeled as team points. Streaks use completion timestamp and match ID for deterministic order. Zero-game values are safe.

Filters: current session, Manila today, Monday-based week, month, all time, custom inclusive local dates. Apply shared filters to profiles, charts, ranking tables, and exports. Rank by wins, exact win ratio, differential, then total team points scored in completed games. Owner-approved update (December 3, 2026): names never affect rank. Exact scoring ties retain player-ID display order, carry an Equal scoring stats label, and receive unique sequential positions (1, 2, 3). This final display order does not claim superior performance. Exclude zero-game players from ranks. Podium renders exactly one player per available position and explains the scoring criteria and exact ties. Standard arrangement is second left, first center, third right. Profiles, standings, and exports use the same ranks.

History includes drafts, assigned, cancelled, abandoned, and completed records with clear statuses. Provide search, pagination, date/session/status filters, detail pages, attendance logs, final podium, and player links.

XLSX session report has Session Summary, Player Attendance, Game Results, Player Statistics, and Leaderboard sheets; filename Pickle_Geng_Session_YYYY-MM-DD.xlsx. Include bold headers, widths, frozen first rows, and typed text cells to neutralize formula prefixes. Include authorized all-time leaderboard and individual-player exports. Stream/download real ZIP-based XLSX, never a renamed CSV.

## Authentication, settings, and security

Session login only, no public registration. Reject inactive staff both at login and on subsequent authenticated requests. Rotate session on login, invalidate on logout, rate-limit login attempts, use hashed passwords, CSRF protection, validation, policy enforcement, output escaping, and appropriate production HTTPS/cookie settings. Administrator creation is an interactive Artisan command with hidden password input and duplicate validation; no baked-in credentials.

Administrators manage facilitators, player edits/archiving, score corrections, and global settings. Both roles operate sessions and view statistics/history. Facilitators export session reports; administrators additionally export all-time and individual reports. Enforce roles server-side on Livewire actions and download endpoints. Prevent deactivating the last active administrator and self-deactivation.

Settings: validated logo upload, facilitator management, operational defaults, and theme preference. Use MIME/content validation, JPEG/PNG/WebP only, bounded size/dimensions, generated paths, no SVG or executable file uploads. Store user theme in user_preferences and local storage for first paint, default dark. Do not expose .env, commit secrets, run migrate:fresh against user databases, or automatically seed production.

## Interface design

Use the supplied navy/lime dark palette and light palette, Inter, white/lime wordmark, restrained borders and corners, tabular score/countdown digits, readable status labels, and Heroicons or Lucide. Contrast-check accent combinations; light-mode lime buttons use dark text if white fails contrast. Team A uses green; Team B uses blue with explicit labels.

The UI/UX search was executed. A narrower retry found the Data-Dense Dashboard style, which fits operational views. Its generated marketing layout, alternate palette, fonts, and motion do not fit the brief and are not adopted. Use the verified style and general accessibility rules only. Taste's marketing hero, full-screen sections, shaders, and elaborate motion conflict with this operational dashboard and the explicit user requirements; preserve its hierarchy, alignment, visual consistency, and rendered QA principles instead.

Desktop sketch:

```text
Sidebar        Header: page / Manila date / theme / staff
Dashboard      Session title and status     Countdown    Extend / End
Open Play      Start/end and progress
Players        Checked in | Playing | Waiting | Courts | Games
Waiting Queue  Court 1       Court 2           Queue / projected next group
Leaderboard    Court 3                         Check in / register
Statistics     Leaderboard podium             Recent games
Game History
Session History
Settings
```

On mobile, order countdown, counts, stacked court cards, scoring controls, queue, leaderboard. Bottom navigation contains Home, Open Play, Players, Rankings, and More; More exposes every remaining destination. Player profile charts include text summaries. Tables adapt to cards or priority columns without whole-page overflow. Modals trap/restore focus, have labels, visible errors, cancellation, loading/disabled submit states, and confirmations for consequential actions. Touch targets are at least 44px; reduced-motion preference is respected. Polling does not overwrite active input or steal focus. Empty dashboard offers session creation plus real directory/history summaries.

## Skills and workflow

Discovered installed skills include using-superpowers, brainstorming, writing-plans, test-driven-development, systematic-debugging, requesting-code-review, verification-before-completion, design-taste-frontend, ui-ux-pro-max, caveman, domain-modeling, codebase-design, and tdd. These provide the requested Superpowers and relevant Matt Pocock principles; no external installation is needed. Read each phase's applicable SKILL.md completely before applying it.

Applied during discovery/design: using-superpowers, brainstorming, moderate caveman, design-taste-frontend, ui-ux-pro-max design search, domain-modeling, and codebase-design. Browser/Sites capabilities were inspected; no browser or hosting verification is claimed. Engineering will use small services, model vocabulary, interface-level tests, and explicit invariants.

The brainstorming skill requires design approval before product code, scaffolding, or dependency installation. Obtain a fresh builder review of this document first. After approval, read writing-plans and write docs/IMPLEMENTATION_PLAN.md, then execute incremental phases and required reviews. Never claim a phase passed without executed verification.

## Implementation phases and evidence

1. Foundation: compatible Laravel/dependencies, migrations/models/factories, staff auth/policies, admin command, base design. Verify auth/roles/schema and build.
2. Players: directory, registration/stars/photos, archive rules, attendance/rest/check-out. Verify validation, duplicate attendance, history, and queue ordering.
3. Open Play: lifecycle, courts, all shuffle modes, assignments, swaps. Verify 18/3, 20/3, 16/4, 3/1 cases, uniqueness and fairness.
4. Results: score rules, completion/rotation, abandonment, audited corrections. Verify all required score cases and independent court rotation.
5. Timer: countdown, extension, closing/reconciliation/finalization. Verify expiry at every mutation and persisted timer behavior.
6. Statistics: shared aggregates/filters, profiles, charts, one player per podium position. Verify calculations, deterministic tie-breakers, corrections, zero games, Manila boundaries.
7. Reports/settings: complete histories/details, XLSX reports, logos, facilitators/preferences. Verify authorization and workbook content/typing.
8. QA: acceptance scenario, MySQL process-level concurrency tests, production build, security review, responsive/light/dark inspection, documentation and deployment guide.

Meaningful tests precede domain implementation. Use PHPUnit or Pest with isolated databases and controlled clock/randomness. MySQL concurrency tests use separate connections/processes coordinated to race activation, assignment, swaps, and result submission; assert persisted constraints and one rotation. Do not represent SQLite tests as concurrency verification.

Inspect actual rendered major pages in both themes at 375, 390, 768, 1024, 1440, and 1920 pixels. Record screenshots/findings and fixes, or a precise tooling limitation. Include empty, loading, validation, populated demo, and modal states. Demo data: 24 fictional players, historical completed sessions/results, and an explicit 18-player/three-court/three-hour balanced session fixture. Never automatically seed demo records in production.

Deliver and maintain AGENTS.md, README.md, docs/PRD.md, ARCHITECTURE.md, DATABASE_SCHEMA.md, DESIGN_SYSTEM.md, SHUFFLE_ALGORITHM.md, SCORING_RULES.md, IMPLEMENTATION_PLAN.md, IMPLEMENTATION_STATUS.md, TESTING.md, and USER_GUIDE.md. README covers environment, migration, admin setup, assets, local startup, scheduler, isolated tests, deployment, and backup/restore. Keep a requirements-to-tests checklist so omitted requirements cannot hide behind a green build.

Production deployment targets a conventional PHP host with supported PHP, MySQL/InnoDB, HTTPS, public/ document root, compiled assets, writable storage/bootstrap cache, and scheduler every minute. Configure secrets externally, APP_NAME="Pickle Geng", APP_DEBUG=false, UTC storage and Manila display, backups including uploads, and tested restoration. No deployment is claimed until an actual target is configured and verified.

## Approval scope

Approve this architecture and the explicitly proposed defaults: Laravel 12 for current PHP compatibility, workspace-owned MySQL when available, similar-skill window 12/bypass threshold 2, Monday weeks, competition ranks with all podium ties, and strict role/export rules above. Minor implementation details remain the builder's responsibility within the master prompt. The complete Version 1 scope remains required.
