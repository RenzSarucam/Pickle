# Database schema

`database/migrations/2026_12_03_000001_create_pickle_domain_tables.php` implements the 15 domain tables and augments Laravel users. Framework migrations supply sessions, cache, and jobs. MySQL deployments use InnoDB, foreign keys, and UTC connection/storage timestamps.

| Table | Responsibility and constraints |
| --- | --- |
| users | Staff name/email/hashed password, role and active flag; unique email |
| players | Permanent directory, nickname/photo, manual 1–5 stars, notes, active/archive flag, soft-delete column |
| open_play_sessions | Schedule, actual start/end, duration/courts, scoring defaults, shuffle/auto assignment, lifecycle, creator |
| session_players | One membership per session/player; availability, check-in/out timestamps, after-game flags |
| attendance_logs | Append-only availability events, UTC occurrence, performing staff |
| courts | Unique session/court number, name, status, enabled flag |
| matches | Unique session/game number; court, state, score/winner, scoring/shuffle snapshots, timing, submitter and reason |
| match_players | Unique match/player and match/team/position; skill snapshot and original queue timestamp |
| player_queue | Unique session/player; waiting only; microsecond queue timestamp and bypass count |
| active_match_assignments | Unique session/player reservation, linked to active match |
| active_court_matches | Unique court and match reservation |
| match_result_audits | Old/new score and winner, correction reason, administrator and timestamp |
| settings | Unique key, serialized defaults or logo storage path |
| user_preferences | Unique user, persistent theme |
| session_control | Singleton ID 1, current session pointer; activation/operation serialization |

Historical references restrict deletion. Application code archives players and preserves cancelled/abandoned games. Foreign keys point to permanent participants and staff; user/password deletion is not a management operation. Operational reservations are released transactionally. There are no duplicated win/loss counters.

Indexes cover directory names/active flag, session date/status, memberships by session/status, game session/status, queue entry time, and all reservation/participant uniqueness constraints. Court count is capped at 50 and ratings are validated at service/form boundaries.

Factories are supplied for users, players, and open play sessions. Default seeding creates no production users/data; DemoSeeder is explicit, environment-guarded, and documented separately.
