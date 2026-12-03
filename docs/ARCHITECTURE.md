# Architecture

Pickle Geng is one Laravel 12 application. Staff authentication uses Laravel sessions; Livewire 4 class components render Blade and call operation services. Tailwind and semantic CSS tokens style the UI; Livewire supplies Alpine. Vite bundles locally hosted Inter, Lucide, and Chart.js. PhpSpreadsheet creates XLSX files.

## Domain operations

Permanent players are separate from staff users. OpenPlaySession owns courts, memberships, attendance events, games, and one shared queue. GameMatch maps to the `matches` table because `match` is a PHP keyword.

PlayerService validates the permanent directory. OpenPlaySessionService manages drafts, activation, courts, extensions, and closing. AttendanceService handles check-in/out, rest, and after-game flags. QueueService owns queue priority. ShuffleService selects/pairs through an injectable RandomSource. CourtAssignmentService reserves courts/players and handles unstarted swaps/cancellation. MatchService owns start/result/correction/abandonment; ScoreValidationService checks legal termination. MatchReleaseService returns eligible players and processes flags. SessionTimerService reconciles expiration/finalization. StatisticsService and LeaderboardService derive completed-game metrics; ReportExportService reuses those filters and calculations.

## Transaction seam

Every session mutation enters SessionTransaction. The singleton session_control row and session row are locked first; ordered courts, matches, memberships, queue rows, and reservations follow. The shared control lock deliberately serializes these small community operations, including activation and cross-court changes. Unique active player/session and court reservations provide database enforcement.

Expiration is reconciled in the outer transaction. The requested operation runs in a nested savepoint. Validation rejection rolls back that operation while allowing the outer transaction to commit Closing/Completed. Successful result submission writes the match, releases reservations, processes flags, appends returning players, and assigns the next group atomically. Duplicate submission rejects the old match and cannot rotate twice.

Court result dialogs retain a locked original match ID. A stale dialog cannot apply a score to a replacement game after another facilitator rotates the court. Started matches preserve participants and snapshots. Correction changes completed results and writes audits without invoking rotation.

## Reads and authorization

StaffAccess refreshes the acting staff record, rejects inactive/unknown roles, and authorizes operate/manage abilities. Laravel model policies express player/session/match permissions. Authenticated routes and persistent Livewire middleware protect initial and subsequent requests. Settings and broad exports require administrator. Session exports permit both staff roles.

StatisticsFilter validates periods and converts Manila calendar boundaries to UTC ranges. Exact win ratios, rather than rounded displayed percentages, break competitive ties. Attendance counts use attendance events; scores and wins use only completed matches. Eager-loaded participants, courts, sessions, and directory data avoid per-player reads in core reports.

## Deployment boundaries

Use conventional PHP/MySQL hosting with HTTPS, persistent uploads, and a minute scheduler. Poll operational views approximately every four seconds; no WebSocket service is required. Local QA and MySQL binaries/data/credentials are ignored development artifacts. The application never auto-seeds fictional production records.
