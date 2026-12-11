# User guide

## Staff and players

Administrators create the first account with `pickle:admin` and manage facilitators in Settings. Facilitators operate sessions, register new players with initial star ratings, and export session reports. Only administrators edit existing player records/stars, archive players, correct results, manage staff/defaults/logo, and export broad/player statistics. Regular players never log in.

In Players, search/filter the directory, register a name, optional nickname/photo/notes, and 1–5 skill stars. Duplicate names show a warning but remain permitted for different people. Archive only after resolving active attendance; history remains available. Profile pages show completed-game metrics, chart summaries, games, and session attendance.

## Run an open play session

1. Create a session draft. Defaults are three courts, three hours, target 11, win by two, balanced shuffle. Set Manila date/start, venue, duration, custom court names, cap/rules, and notes as needed.
2. Start the draft on Dashboard. The actual start determines the authoritative countdown; scheduled start remains recorded.
3. Select registered players in Bring players in and check in together. Register & check in adds a new player directly from this panel. Directory check-in also works.
4. Press Shuffle & assign. Four eligible players reserve each court; the remainder stay in the shared queue. With 18 players and three courts, 12 are assigned and six wait.
5. Start each assigned game. Before starting, swap teammates/opponents, players from other assigned courts, or a waiting replacement. Reshuffle unstarted games if needed. Playing participants are frozen.
6. Submit the final legal score when a game ends. The court immediately takes the next eligible group; other courts keep playing. Finished players return behind older waiters unless resting or checking out. Start the next assigned game explicitly.

## Availability and emergencies

Waiting players may check out or rest from queue actions. Resume returns resting players to the back. Players can also change availability from the directory. Assigned checkout/rest safely cancels that unstarted assignment, preserves unaffected queue priority, and fills available courts fairly. Playing checkout/rest requests take effect after the game; the UI does not remove participants mid-game.

For an emergency, abandon the ongoing game with a reason first, then check the player out. Abandoned games have no invented score and do not affect rankings. Cancelled assignments remain in history and restore unplayed priority.

## Timer and closing

The timer survives refresh, sign-out, and device changes. It warns at 30/15/5 minutes. At zero, the session closes, releases unstarted assignments, stops new starts/assignments, and lets ongoing games finish. It finalizes when none remain, checking remaining attendees out with preserved events.

Use Extend minutes for 15, 30, 60, or any valid custom minute count. An active or still-closing session can extend; completed sessions never reopen. End session follows the same closing rules. Only one active or closing session is permitted at once. Add courts while active; disable only idle courts.

## Results, rankings, and reports

Each PNG repeats the Top 3 podium and includes up to **23 remaining-player rows**: normally ranks **4–26**, then **27–49**, and so on. Very long wrapped names may cause an earlier split to keep the image readable. Download every numbered image to include all ranked players.

In Session History, open a session and choose **Export PNG** beside **Export session XLSX**, then **Download PNG** in the preview. The image includes that session's name/date/venue, gold/silver/bronze crowns, ranked players, games/wins/losses/win percentage, and win/loss points from completed games only. Long standings split into numbered images. Administrators and facilitators can export session standings; broad Leaderboard PNG export remains administrator-only. Access is checked again before download.

Game History preserves every state. Administrators select Correct result for a completed match, enter legal scores and a reason, and save an audit. Rankings/profile/report metrics update; rotation never repeats.

Rankings sort by wins, exact win percentage, point differential, then total team points scored. Each player has a unique position. Exact scoring ties are labelled and keep player record order. Zero-game players are unranked; stars are ability assessments, not points. Team scores are credited to each teammate and are not individual rally counts.

Filter current session, Manila today/week/month, all time, or custom dates. Session History opens attendance events, assignments, scores, statistics, and standings. Export session XLSX produces five formatted worksheets. Administrators can additionally export filtered rankings and individual-player statistics.

For a shareable rankings picture, select the period on Leaderboard, choose **Export PNG**, then **Download PNG** in the preview. The navy/lime image places Top 3 on a podium and all remaining players below in rank order. Games, wins, losses, and win percentage reflect each player's actual completed matches in that period. Long standings are split into numbered images; download each to include everyone. Only administrators can prepare/download these exports. **Export Excel** retains the spreadsheet format. Close the preview with the close button or Escape.

## Display and settings

When a newer deployed version is detected in an already-open staff tab, a small **New update available** banner appears. **Update now** checks the connection and refreshes the page to the deployed version; wait for saves/uploads to finish and review any edited-form warning. **Later** hides the notice for **20 minutes**, then reminds again if the loaded page is still older. Repeated Later restarts that period; matching tabs share the deadline. Closed/background tabs can show an overdue reminder when you return. Saved games, players, scores, and server timers remain stored normally.

This is a website refresh notice: the new code must already be deployed, and newly opened pages use it immediately. The monitor must first be deployed and loaded before it can notify a tab about future deployments. If browser storage is unavailable, the current tab still remembers Later while it stays open.

Pickle Geng shows a branded loading screen on first opening and during slower page changes, using your saved dark/light theme. It fades away when the page is ready. If loading takes longer than usual or a page file fails, use Retry to load the intended page again. During a slow page change, Stay on this page cancels that navigation and keeps the current page available. Offline messages update when the connection returns; retries are explicit and do not resubmit game scores or other changes.

Use the sun/theme control for persistent light/dark mode. Mobile More contains Queue, Statistics, History, Settings, and logout. Administrators can change new-session defaults, replace the logo using a validated image, and create/edit/deactivate facilitators. Account deactivation removes access on subsequent requests.

## Restore an archived player

As an administrator, open Players, set Status to Archived players, find the player, and choose Restore. The player returns to Active players with their name, stars, photo, notes and history preserved. The All players filter also exposes Restore for archived players. Restore does not check the player into a session; check them in separately when ready.
