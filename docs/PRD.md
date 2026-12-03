# PICKLE GENG — CODEX MASTER DEVELOPMENT PROMPT

## 01. ROLE AND OBJECTIVE

Act as a senior full-stack Laravel developer, software architect, database engineer, UI/UX designer, and QA engineer.

Build a complete, functional, maintainable, production-ready web application named **Pickle Geng**.

Tagline: Play. Shuffle. Repeat.

Pickle Geng is a Pickleball Open Play Management System designed for recreational pickleball communities and game facilitators.

The application must simplify player attendance, skill-based shuffling, court assignments, waiting queues, automatic player rotation, final match scoring, session timing, player statistics, and leaderboards.

You are responsible for the complete development lifecycle, from initial project setup to implementation, testing, visual verification, and deployment documentation.

Do not merely provide a plan or code samples. Implement the actual application inside the current project directory.

---

## 02. MANDATORY CODEX SKILLS

Discover and use my existing installed Codex skills:

- Taste Skill / Design Taste Frontend
- UI/UX Pro Max
- Superpowers
- Matt Pocock Skills
- Caveman

Before implementation:

1. Inspect the current project directory.
2. Read existing AGENTS.md instructions.
3. Discover installed Codex skills and their actual invocation methods.
4. Read the relevant SKILL.md files completely.
5. Inspect available development, browser, testing, and MCP tools.
6. Establish which skills apply to each development phase.

Do not fabricate skill names, paths, commands, or successful invocations.

If an expected skill is unavailable, report it and continue using available capabilities.

Do not install external skills without authorization.

### Taste Skill

Use as the visual design lead.

Responsibilities:

- Premium human-crafted interface.
- Strong visual hierarchy.
- Intentional typography.
- Clean sports-inspired layouts.
- Professional dashboards.
- Distinctive court cards.
- High-quality leaderboard podium.
- Visual refinement of every application page.

Avoid generic AI-generated interfaces, excessive gradients, unnecessary glassmorphism, repetitive card layouts, excessive rounded elements, meaningless decorations, and distracting animations.

### UI/UX Pro Max

Use as the design system and usability lead.

Apply its documented design-system capabilities when available.

Responsibilities:

- Color system.
- Typography system.
- Responsive layouts.
- Accessibility.
- Navigation.
- Form usability.
- Touch-friendly controls.
- Interaction states.
- Mobile and outdoor readability.
- Consistent light and dark modes.

### Superpowers

Use as the engineering workflow lead.

Apply relevant installed skills for:

- Brainstorming.
- Requirements analysis.
- Implementation planning.
- Test-driven development.
- Systematic debugging.
- Incremental implementation.
- Code review.
- Verification before completion.

Respect mandatory approval checkpoints required by installed skills.

Never claim successful implementation without verification.

### Matt Pocock Skills

Use relevant installed skills for:

- Requirements clarification.
- Domain modeling.
- Software architecture.
- Feature decomposition.
- Test-driven development.
- Refactoring.
- Maintainability.
- Improving module boundaries.
- Reducing unnecessary complexity.

Adapt engineering principles to Laravel and PHP.

Avoid god classes, duplicated business logic, unnecessary abstraction, and oversized Livewire components.

### Caveman

Use moderate Caveman communication throughout development.

Keep progress reports concise and meaningful.

Do not omit security warnings, architecture decisions, database risks, test failures, or installation instructions.

Caveman must not affect code quality, application interface text, or required documentation.

### Skill priority

1. User-approved project scope.
2. Security, correctness, and data integrity.
3. Superpowers engineering workflow.
4. Matt Pocock architecture principles.
5. UI/UX Pro Max usability.
6. Taste Skill visual quality.
7. Caveman communication efficiency.

---

## 03. TECHNOLOGY STACK

Use:

- Laravel
- Laravel Livewire
- Tailwind CSS
- Alpine.js
- MySQL
- Chart.js
- Laravel Excel or compatible XLSX package
- Lucide Icons or Heroicons
- Inter font
- Vite
- Pest or PHPUnit

Use stable, mutually compatible versions.

Inspect PHP, Composer, Node.js, NPM, MySQL, and existing dependencies.

Initialize a new Laravel application if the project directory is empty.

Preserve existing working files and configurations.

Do not introduce React, Vue, or a separate frontend framework.

Application timezone: Asia/Manila.

Store timestamps in UTC and display them using the configured timezone.

Set APP_NAME to "Pickle Geng".

Do not hardcode secrets or database credentials.

---

## 04. APPROVED VERSION 1 SCOPE

Implement:

- Admin and Facilitator Login.
- Player Registration.
- Overall 1–5 Star Rating.
- Player Check-in and Check-out.
- Open Play Session Creation.
- Configurable Number of Courts.
- Configurable Session Duration.
- Random Shuffle.
- Balanced Skill Shuffle.
- Similar Skill Shuffle.
- Automatic Court Assignment.
- Automatic Waiting Queue.
- Fair Player Rotation.
- Manual Player Swap.
- Final Score Submission.
- Automatic Wins and Losses Recording.
- Session Countdown Timer.
- Top Three Podium Leaderboard.
- Individual Player Statistics.
- Session and Game History.
- Excel Export.
- Mobile Responsive Design.
- Light and Dark Mode.

Do not implement:

- Tournament management.
- Court reservations.
- Online payments.
- Membership subscriptions.
- Social networking.
- Individual player accounts.
- Detailed technical pickleball skill assessments.
- Playing style profiles.
- Point-by-point live scoring.
- External player rating integrations.

Keep Version 1 simple.

---

## 05. BRANDING AND DESIGN SYSTEM

Application Name: Pickle Geng

Tagline: Play. Shuffle. Repeat.

Create an original premium sports-inspired identity.

### Dark mode

- Background: #101722
- Sidebar: #151E2B
- Card surface: #202B3A
- Primary accent: #B9EF48
- Secondary accent: #3276AA
- Primary text: #F8FAFC
- Secondary text: #94A3B8
- Border: #334155
- Success: #22C55E
- Warning: #F59E0B
- Danger: #EF4444

### Light mode

- Background: #F5F7FA
- Surface: #FFFFFF
- Primary text: #101722
- Secondary text: #64748B
- Primary accent: #65A30D
- Border: #E2E8F0

### Podium colors

- Gold: #EAB308
- Silver: #CBD5E1
- Bronze: #CD7F32

### Design requirements

- Premium modern sports SaaS design.
- Default dark mode.
- Persistent light mode preference.
- Bold and readable scores.
- Clean navigation.
- Responsive layouts.
- Professional icons.
- Clear court statuses.
- Accessible color contrast.
- Large mobile controls.
- Consistent spacing.
- Loading states.
- Helpful empty states.
- Toast notifications.
- Confirmation dialogs.
- No horizontal overflow.
- No fake production data.

Create a bold Pickle Geng wordmark with white and lime green typography.

Allow administrator logo replacement.

Use Taste Skill and UI/UX Pro Max together to refine the visual design.

---

## 06. USER AUTHENTICATION

Use Laravel session-based authentication.

Disable public registration.

### Administrator

Can:

- Manage facilitator accounts.
- Add, edit, and archive players.
- Modify star ratings.
- Create and manage sessions.
- Manage courts and queues.
- Submit and correct scores.
- View statistics.
- Export reports.
- Manage settings.

### Facilitator

Can:

- Add players.
- Check players in and out.
- Create sessions.
- Shuffle players.
- Manage court assignments.
- Swap assigned players.
- Submit final scores.
- View statistics and history.
- Export session reports.

Regular players do not require login accounts.

Provide a secure Artisan command to create the initial administrator.

Never use hardcoded production credentials.

---

## 07. WEBSITE NAVIGATION

Desktop sidebar:

- Dashboard
- Open Play
- Players
- Waiting Queue
- Leaderboard
- Statistics
- Game History
- Session History
- Settings

Include user profile, theme toggle, and logout.

Mobile bottom navigation:

- Home
- Open Play
- Players
- Rankings
- More

Ensure all functionality remains accessible on mobile devices.

---

## 08. PLAYER MANAGEMENT

Create a permanent player directory.

Player fields:

- Unique ID.
- Full name.
- Optional nickname.
- Optional profile picture.
- Overall skill rating.
- Active or archived status.
- Optional notes.
- Registration timestamp.

Do not require player email, password, or phone number.

### Star rating

- 1 Star: Beginner.
- 2 Stars: Novice.
- 3 Stars: Intermediate.
- 4 Stars: Advanced.
- 5 Stars: Expert.

Use an interactive five-star component.

Star rating is manually assigned and used for shuffling.

Do not automatically change star ratings based on wins or losses.

### Player directory

Include search, pagination, skill filters, active/archive filters, add/edit actions, check-in/check-out actions, and statistics links.

Warn about duplicate names but allow legitimate players with identical names.

Archive players with historical records rather than permanently deleting them.

---

## 09. OPEN PLAY SESSION CREATION

Required fields:

- Session name.
- Date.
- Start time.
- Duration in hours and minutes.
- Number of courts.
- Target game score.
- Win-by-two setting.
- Shuffle mode.

Optional fields:

- Venue.
- Session notes.
- Custom court names.
- Custom score cap.

Defaults:

- 3 courts.
- 3 hours.
- Doubles only.
- Four players per court.
- Two players per team.
- Target score: 11.
- Win by two: disabled for new sessions (owner-approved change, December 3, 2026). First to the target wins; 11–10, 15–14, and 21–20 are valid. The creation UI uses this rule without a win-by-two toggle or score-cap controls. Existing stored match rules remain authoritative; the win-by-two examples below document legacy snapshots.
- Balanced Skill Shuffle.

Support 11, 15, and 21-point games.

Generate court names automatically.

Allow custom names and a configurable maximum of 50 courts.

### Session lifecycle

Draft → Active → Closing → Completed.

Also support Cancelled.

Allow only one active or closing session at a time.

Enforce this constraint using database transactions and locking.

Start the timer when the session begins.

Preserve the actual start time separately from the scheduled start time.

Calculate the operational end time using the actual start time and configured duration.

---

## 10. PLAYER CHECK-IN AND CHECK-OUT

Facilitators can search registered players and check them in.

Support bulk check-in and quick registration directly from the Open Play page.

Player session statuses:

- Waiting.
- Assigned.
- Playing.
- Resting.
- Checked Out.

### Check-in

- Record attendance time.
- Add player to session.
- Add player to waiting queue.
- Prevent duplicate active check-in.
- Refresh dashboard.

### Check-out

Waiting players:

- Remove from queue.
- Record check-out time.
- Preserve statistics.

Assigned players:

- Cancel or replace the unstarted assignment safely.
- Return unaffected players to their appropriate queue positions.

Playing players:

- Offer Finish Game and Check Out.
- Prevent unsafe removal from active games.
- Allow emergency withdrawal only after resolving or abandoning the game.

Never fabricate scores for abandoned games.

### Resting

Allow temporary rest.

Players currently playing may request rest after their game.

Exclude resting players from assignments.

Returning players join the queue fairly.

Allow repeated check-in and check-out during the same session.

Preserve attendance history.

---

## 11. SHUFFLE ENGINE

Create a dedicated ShuffleService.

### Random Shuffle

- Select eligible players fairly from the front of the queue.
- Randomize groups and doubles partnerships.
- Do not allow new players to repeatedly bypass older waiting players.

### Balanced Skill Shuffle

Select the next four eligible players.

Evaluate the three possible doubles team pairings.

Calculate the absolute difference between team star totals.

Choose the combination with the lowest difference.

Use fewer repeated teammates as a secondary criterion.

Randomize equivalent options.

Example:

5-star + 1-star = 6.

4-star + 2-star = 6.

### Similar Skill Shuffle

- Use a bounded candidate window from the front of the queue.
- Always include the oldest eligible player.
- Choose remaining players with similar ratings.
- Track bypass counts.
- Force inclusion of repeatedly bypassed players.
- Prevent starvation of low or high skill players.

### Mandatory fairness rules

- Prioritize longest waiting players.
- Use fewer session games as a secondary priority for equivalent waiting times.
- Avoid repeated teammates and opponents when practical.
- Never assign players to multiple courts.
- Exclude resting and checked-out players.
- Exclude assigned and playing players.
- Never interrupt active games.
- Returning players join behind existing waiting players.
- Fairness overrides perfect skill matching.

Make randomization controllable for automated testing.

---

## 12. AUTOMATIC COURT ASSIGNMENT

Each court contains four unique players.

Each team contains two players.

Court statuses:

- Available.
- Assigned.
- Playing.
- Disabled.

Provide an initial Shuffle and Assign Courts button.

After initial activation, automatically fill available courts whenever enough eligible players exist.

### Assignment workflow

1. Lock the active session.
2. Confirm the session has not expired.
3. Find available courts.
4. Select eligible waiting players.
5. Generate team pairings.
6. Verify player uniqueness.
7. Create assigned match.
8. Create match participant records.
9. Create active assignment records.
10. Update player statuses.
11. Update court status.
12. Remove assigned players from queue.
13. Commit transaction.
14. Refresh interface.

Use MySQL transactions and consistent row-locking order.

Prevent concurrent requests from creating duplicate assignments.

If fewer than four eligible players exist, leave the court idle.

### Court card

Display:

- Court name.
- Game number.
- Current status.
- Team A players.
- Team B players.
- Individual stars.
- Combined team stars.
- Game duration.
- Start Game.
- Swap Players.
- Submit Final Score.
- Cancel Game.

Use green accents for Team A and blue accents for Team B.

Allow additional courts to be created during an active session.

Only disable a court when it has no assigned or ongoing match.

---

## 13. MANUAL PLAYER SWAP

Before a match begins, support:

- Swapping teammates.
- Swapping opposing players.
- Swapping players between assigned courts.
- Replacing an assigned player with a waiting player.
- Reshuffling unstarted matches.
- Cancelling an assignment.

Display team skill totals.

Preserve original queue priority for players removed before playing where appropriate.

Do not permit participant changes after a game begins.

Use database transactions for all swaps.

---

## 14. WAITING QUEUE AND COURT ROTATION

Maintain one shared waiting queue across all courts.

Do not permanently tie waiting groups to specific courts.

Display:

- Queue position.
- Player name.
- Star rating.
- Waiting duration.
- Games played.
- Wins.
- Losses.

Highlight the next projected group.

Label it:

NEXT GROUP — FIRST AVAILABLE COURT.

Show upcoming groups below.

### Rotation example

20 checked-in players.

3 courts.

12 players playing.

8 players waiting.

Court 1 finishes.

The facilitator submits the final score.

Automatically:

1. Save the completed game.
2. Determine winners and losers.
3. Release Court 1.
4. Return eligible finished players to the end of the queue.
5. Exclude players resting or checking out.
6. Assign the next four eligible waiting players to Court 1.
7. Refresh court cards.
8. Refresh waiting queue.
9. Refresh leaderboard and statistics.

Do not wait for Court 2 or Court 3 to finish.

Recently finished players may fill remaining slots when fewer than four previously waiting players exist.

Older waiting players must receive priority.

---

## 15. FINAL SCORE SUBMISSION

Implement final score entry only.

The score modal displays:

- Court and game number.
- Team A players.
- Team B players.
- Team A score.
- Team B score.
- Plus and minus controls.
- Automatically detected winner.
- Save Result and Assign Next Players button.

### Validation

Scores must be non-negative integers.

Completed matches cannot have tied scores.

Use the scoring rules stored when the match was created.

For target 11, uncapped win-by-two:

Valid:

- 11–0
- 11–7
- 11–9
- 12–10
- 15–13

Invalid:

- 10–8
- 11–10
- 12–9
- 15–12
- 11–11
- Negative scores.
- Decimal scores.

For uncapped win-by-two:

- Winning score must reach target.
- Winning margin must be at least two.
- Scores above target require an exact two-point margin.

Without win-by-two:

- Winning score equals target.
- Losing score is below target.

Support configurable caps.

A cap may allow a one-point winning margin only when explicitly enabled.

Reject scores that could not occur under configured game-ending rules.

Create ScoreValidationService.

### Result transaction

- Lock the session and match.
- Verify the match is in progress.
- Validate scores.
- Prevent duplicate submission.
- Store winner and scores.
- Record completion timestamp.
- Calculate duration.
- Release active assignments.
- Update player availability.
- Return eligible players to queue.
- Assign the next group.
- Commit transaction.

Statistics must derive from completed matches.

### Score correction

Administrator only.

Require a correction reason.

Preserve old and new values in an audit table.

Recalculate statistics.

Never trigger a duplicate court rotation.

---

## 16. SESSION COUNTDOWN

Display:

- Session name.
- Start time.
- End time.
- Total duration.
- Elapsed time.
- Remaining time.
- Progress bar.

Use a persisted server-side end timestamp.

The timer must survive browser refresh, logout, and device changes.

Use Alpine.js for visual countdown rendering.

Server time remains authoritative.

Warnings:

- 30 minutes remaining.
- 15 minutes remaining.
- 5 minutes remaining.
- Session ending.

At zero:

- Change session to Closing.
- Stop new assignments.
- Prevent starting assigned games.
- Release unstarted assignments.
- Allow ongoing games to finish.
- Finalize when no active games remain.

Support session extensions of 15 minutes, 30 minutes, one hour, or custom duration.

Allow manual ending.

Use a Laravel scheduled command to reconcile expired sessions.

Enforce expiration during every relevant server-side action.

Do not automatically extend completed sessions.

---

## 17. DASHBOARD LAYOUT

Create a premium, operationally efficient dashboard.

### Desktop

Header:

- Pickle Geng branding.
- Date.
- Theme toggle.
- Profile menu.

Session overview:

- Session name.
- Live status.
- Large countdown.
- Progress.
- Start/end time.
- Extend and End Session actions.

Statistics strip:

- Checked-in players.
- Playing players.
- Waiting players.
- Available courts.
- Completed games.

Main area:

- Court cards on the left.
- Waiting queue on the right.
- Current leaderboard and recent matches below.

### Mobile

Prioritize:

1. Session countdown.
2. Player counts.
3. Court cards.
4. Score submission.
5. Waiting queue.
6. Leaderboard.

Use large controls suitable for use at pickleball courts.

### Empty state

Show Start New Session, registered player count, previous session summary, recent games, and all-time top players.

Do not display fabricated live data.

---

## 18. PLAYER STATISTICS

Create individual player profile pages.

Calculate from completed matches only:

- Games played.
- Wins.
- Losses.
- Win percentage.
- Points for.
- Points against.
- Point differential.

Show separate Win points and Loss points totals in standings, podiums, profiles, and spreadsheet exports. Win points sum the player's team's scores in completed wins; Loss points sum that team's scores in completed losses, not points conceded. Both respect the selected period/session. Their sum remains total team points scored for existing ranking criteria.
- Current win streak.
- Longest win streak.
- Sessions attended.
- Average points.
- Average match duration.
- Leaderboard rank.

Formulas:

Win Percentage = Wins / Games Played × 100.

Point Differential = Points For − Points Against.

Average Points = Points For / Games Played.

Handle zero-game records safely.

Team scores are credited to each team member.

Do not represent them as individually scored rallies.

Display:

- Player avatar or initials.
- Name and stars.
- Statistics cards.
- Win/loss doughnut chart.
- Performance trend chart.
- Recent games.
- Session history.

Filters:

- Current Session.
- Today.
- Weekly.
- Monthly.
- All Time.
- Custom Date Range.

Use Asia/Manila calendar boundaries.

---

## 19. TOP THREE PODIUM LEADERBOARD

Create a visually distinctive sports podium.

Arrangement:

- Second place on left.
- First place in center.
- Third place on right.

First place:

- Gold.
- Tallest podium.
- Crown or trophy.
- Avatar.
- Player name.
- Wins.
- Win percentage.

Second place:

- Silver.
- Medium-height podium.

Third place:

- Bronze.
- Lower podium.

Display remaining players in a ranking table.

Columns:

- Rank.
- Player.
- Stars.
- Games.
- Wins.
- Losses.
- Win percentage.
- Point differential.

Ranking priority:

1. Highest wins.
2. Highest win percentage.
3. Highest point differential.
4. Highest total team points scored across completed games.

Names do not affect ranking. Exact ties across all four scoring criteria keep stable player-ID display order and are labelled "Equal scoring stats"; this ordering does not claim better performance. Give every ranked player a unique sequential position (1, 2, 3…). Owner-approved change: December 3, 2026.

Do not use skill stars as ranking points.

Exclude zero-game players from ranked positions.

Show one player per podium position and disclose scoring criteria and exact ties. Use the same ordering for podiums, standings, player profiles, and exports. Points are the player's team's recorded scores, not individual rally points.

Provide current session, daily, weekly, monthly, all-time, and custom date filters.

---

## 20. HISTORY AND REPORTS

### Session History

Display:

- Session name.
- Date.
- Venue.
- Start/end times.
- Duration.
- Number of courts.
- Total participants.
- Total completed games.
- Top players.
- Status.

Session details contain:

- Attendance logs.
- Court assignments.
- Game scores.
- Winners.
- Player statistics.
- Final podium.
- Excel export.

### Game History

Display:

- Game number.
- Session.
- Court.
- Team A.
- Team B.
- Final scores.
- Winner.
- Duration.
- Date.
- Status.

Provide search and filters.

Preserve cancelled and abandoned games without counting them toward rankings.

---

## 21. DATABASE SCHEMA

Create migrations, Eloquent models, relationships, factories, seeders, indexes, and foreign keys.

Use the following core tables.

### users

id, name, email, password, role, is_active, remember_token, timestamps.

### players

id, full_name, nickname, profile_photo, skill_rating, notes, is_active, timestamps, deleted_at.

Validate skill_rating from 1 to 5.

### open_play_sessions

id, name, venue_name, session_date, scheduled_start_at, started_at, scheduled_end_at, ended_at, duration_minutes, court_count, target_score, win_by_two, score_cap, cap_allows_one_point_win, shuffle_mode, auto_assignment_enabled, status, notes, created_by, timestamps.

### session_players

id, session_id, player_id, status, first_checked_in_at, last_checked_in_at, checked_out_at, checkout_after_game, rest_after_game, timestamps.

Unique: session_id + player_id.

### attendance_logs

id, session_player_id, action, occurred_at, performed_by, created_at.

### courts

id, session_id, court_number, name, status, is_enabled, timestamps.

Unique: session_id + court_number.

### matches

id, session_id, court_id, game_number, team_a_score, team_b_score, winning_team, target_score, win_by_two, score_cap, cap_allows_one_point_win, shuffle_mode, status, assigned_at, started_at, ended_at, duration_seconds, result_submitted_by, cancellation_reason, timestamps.

Unique: session_id + game_number.

Statuses: assigned, in_progress, completed, cancelled, abandoned.

### match_players

id, match_id, player_id, team, position, skill_rating_snapshot, original_queue_joined_at, timestamps.

Unique constraints:

- match_id + player_id.
- match_id + team + position.

### player_queue

id, session_id, player_id, joined_queue_at, bypass_count, timestamps.

Unique: session_id + player_id.

Contains currently waiting players only.

### active_match_assignments

id, session_id, match_id, player_id, created_at.

Unique: session_id + player_id.

Prevents concurrent multiple-court assignment.

### active_court_matches

id, court_id, match_id, created_at.

Unique: court_id.

Prevents multiple active matches on one court.

### match_result_audits

id, match_id, old_team_a_score, old_team_b_score, new_team_a_score, new_team_b_score, old_winning_team, new_winning_team, correction_reason, corrected_by, created_at.

### settings

id, key, value, timestamps.

Unique: key.

### user_preferences

id, user_id, theme, timestamps.

Unique: user_id.

### session_control

id, current_session_id, updated_at.

Singleton used to serialize session activation.

### Database rules

- Use InnoDB transactions.
- Use foreign keys and appropriate indexes.
- Preserve historical records.
- Enforce unique active player and court assignments.
- Use consistent row-locking order.
- Store scoring rules per match.
- Store skill rating snapshots.
- Derive statistics from completed matches.
- Avoid duplicated counters that may become inconsistent.

---

## 22. APPLICATION ARCHITECTURE

Suggested services:

- OpenPlaySessionService
- AttendanceService
- QueueService
- ShuffleService
- CourtAssignmentService
- MatchService
- ScoreValidationService
- StatisticsService
- LeaderboardService
- SessionTimerService
- ReportExportService

Suggested Livewire components:

- Dashboard
- PlayerManager
- PlayerForm
- StarRating
- SessionCreator
- OpenPlayManager
- CourtCard
- WaitingQueue
- PlayerCheckIn
- PlayerSwapModal
- MatchResultModal
- SessionCountdown
- Leaderboard
- PlayerStatistics
- SessionHistory
- SessionDetails
- GameHistory
- SettingsManager

Keep business logic out of Blade templates.

Avoid oversized Livewire components.

Use Laravel policies, validation, Eloquent relationships, and eager loading.

Avoid N+1 queries and unnecessary abstractions.

Use Livewire polling at approximately 3–5 seconds for operational data.

Do not require WebSockets for Version 1.

Refresh immediately after user actions.

Database is the authoritative source.

---

## 23. EXCEL EXPORT

Generate actual XLSX reports.

Filename:

Pickle_Geng_Session_YYYY-MM-DD.xlsx

Worksheets:

1. Session Summary.
2. Player Attendance.
3. Game Results.
4. Player Statistics.
5. Leaderboard.

Include readable formatting, bold headers, appropriate column widths, and frozen header rows.

Support all-time leaderboard and individual player exports.

Protect against spreadsheet formula injection.

Restrict exports to authorized users.

---

## 24. SECURITY

Implement:

- Authentication.
- Password hashing.
- Role authorization.
- CSRF protection.
- Server-side validation.
- Rate limiting.
- Secure sessions.
- Safe image uploads.
- Mass assignment protection.
- Output escaping.
- Transaction integrity.
- Score correction auditing.

Never expose secrets.

Never commit .env files.

Never bypass authentication.

Do not execute destructive database commands against existing user databases.

Do not use migrate:fresh without explicit authorization.

---

## 25. AUTOMATED TESTING

Use relevant Superpowers and Matt Pocock testing skills.

### Required tests

Authentication:

- Administrator login.
- Facilitator login.
- Unauthorized access rejected.
- Role restrictions.
- Inactive users rejected.

Players:

- Valid registration.
- Invalid star ratings rejected.
- Duplicate check-in prevented.
- Archived players excluded.
- Re-check-in preserves records.

Assignment:

- 18 players, 3 courts: 12 assigned, 6 waiting.
- 20 players, 3 courts: 12 assigned, 8 waiting.
- 16 players, 4 courts: 16 assigned, zero waiting.
- 3 players, 1 court: zero assigned, 3 waiting.
- Exactly four unique players per game.
- Two players per team.
- No duplicate active assignments.
- No simultaneous multiple games per court.

Shuffle:

- Balanced Skill chooses minimum skill difference.
- Random mode respects waiting priority.
- Similar Skill prevents starvation.
- Resting and checked-out players excluded.
- Returning players join behind existing waiting players.

Scoring:

- Valid and invalid scores.
- Different target scores.
- Score caps.
- Duplicate submissions.
- Correction auditing.
- Cancelled games excluded.

Rotation:

- First available court receives next group.
- Other courts remain unaffected.
- Finished players return fairly.
- Checkout-after-game works.
- Rest-after-game works.
- Concurrent submissions do not duplicate assignments.

Timer:

- Refresh preserves timer.
- Expired session stops new games.
- Existing games may finish.
- Session extension works.
- Session finalization works.
- Only one active or closing session exists.

Statistics:

- Winners receive one win.
- Losers receive one loss.
- Correct points and win percentage.
- Zero-game handling.
- Corrected results update rankings.
- Cancelled games excluded.

Leaderboard:

- Ranking priorities.
- Unique sequential positions and deterministic tie-breakers.
- Podium behavior.
- Date filters.
- Zero-game players unranked.

Exports:

- Actual XLSX output.
- Required worksheets.
- Correct data.
- Authorization.

Use an isolated testing database.

Run concurrency tests against MySQL.

Never claim tests passed unless executed successfully.

---

## 26. DEVELOPMENT DATA

Create development-only seeders with:

- 24 fictional players.
- Mixed star ratings.
- Sample completed sessions.
- Historical match scores.
- Sample leaderboard.

Provide a demo with:

- 18 players.
- 3 courts.
- 3-hour session.
- 11-point games.
- Balanced Skill Shuffle.

Never seed fictional records automatically into production.

---

## 27. CODEX PROJECT DOCUMENTATION

Create and maintain AGENTS.md.

Include:

- Project overview.
- Technology stack.
- Scope.
- Skill responsibilities.
- Coding conventions.
- Business rules.
- Database constraints.
- Security requirements.
- Test commands.
- Design standards.

Also create:

- README.md
- docs/PRD.md
- docs/ARCHITECTURE.md
- docs/DATABASE_SCHEMA.md
- docs/DESIGN_SYSTEM.md
- docs/SHUFFLE_ALGORITHM.md
- docs/SCORING_RULES.md
- docs/IMPLEMENTATION_PLAN.md
- docs/IMPLEMENTATION_STATUS.md
- docs/TESTING.md
- docs/USER_GUIDE.md

Keep documentation accurate.

Preserve unrelated existing instructions.

README must include installation, environment setup, migrations, admin creation, build commands, startup, scheduler configuration, testing, deployment, and backup instructions.

---

## 28. IMPLEMENTATION PHASES

Phase 1 — Foundation:

Project inspection, skill discovery, Laravel setup, database, authentication, roles, base layout, design system.

Phase 2 — Players:

Registration, rating, directory, check-in, check-out, attendance.

Phase 3 — Open Play:

Sessions, courts, queue, shuffle engine, manual swaps, assignments.

Phase 4 — Match Results:

Scoring, validation, automatic rotation, concurrency protection, corrections.

Phase 5 — Timer:

Countdown, warnings, extensions, expiration, finalization.

Phase 6 — Statistics:

Player profiles, charts, rankings, podium.

Phase 7 — Reports:

Session history, game history, Excel exports, settings.

Phase 8 — Quality Assurance:

Automated tests, concurrency tests, security, responsive testing, visual refinement, documentation.

Verify each phase before continuing.

Use Codex's available native planning and development capabilities.

Respect tool permissions and mandatory skill approval requirements.

---

## 29. VISUAL VERIFICATION

Use available browser tools to inspect actual rendered pages.

Test viewport widths:

375px, 390px, 768px, 1024px, 1440px, and 1920px.

Test both themes.

Review all major pages using Taste Skill and UI/UX Pro Max.

Check layout, spacing, contrast, charts, navigation, touch targets, modals, responsiveness, and functional controls.

Fix verified problems.

If browser tools are unavailable, document the limitation.

Do not claim visual verification without actual inspection.

---

## 30. ACCEPTANCE SCENARIO

The application must support the following complete workflow:

1. Administrator logs in.
2. Registers players.
3. Assigns star ratings.
4. Creates a three-hour session.
5. Configures three courts.
6. Checks in 18 players.
7. Shuffles and assigns courts.
8. Twelve players are assigned.
9. Six players are waiting.
10. Games start.
11. Court 1 finishes.
12. Facilitator submits 11–7.
13. Winners and losers receive correct statistics.
14. Finished players join the back of the queue.
15. Next four waiting players enter Court 1.
16. Other courts remain unaffected.
17. Leaderboard updates.
18. Waiting player checks out.
19. Checked-out player is excluded from rotation.
20. Refresh preserves application state.
21. Timer reaches zero.
22. New games stop.
23. Existing games finish.
24. Session is finalized.
25. Top three podium is displayed.
26. Player statistics and game history are available.
27. Session report exports to Excel.
28. Website works on desktop and mobile.

---

## 31. FINAL EXECUTION INSTRUCTIONS

Implement the complete application.

Do not stop after planning.

Do not create nonfunctional placeholder features.

Do not perform destructive operations without permission.

Use sensible defaults for minor unspecified implementation details and document them.

Track implementation status.

Run tests and fix confirmed defects.

Provide a final report containing:

- Skills discovered and applied.
- Implemented features.
- Files created or modified.
- Database migrations.
- Test execution results.
- Visual verification results.
- Installation commands.
- Startup commands.
- Administrator setup.
- Deployment instructions.
- Known limitations.

Begin now by inspecting the project directory, reading AGENTS.md, discovering installed Codex skills, and establishing the implementation plan.
