# Pickle Geng

Language for recreational pickleball open play, attendance, court assignment, and results.

## Language

**Player**:
A person in the permanent pickleball directory who can attend sessions without a login account.
_Avoid_: User, account

**Staff user**:
An administrator or facilitator who signs in to operate Pickle Geng.
_Avoid_: Player account

**Skill rating**:
A manually assigned one-to-five-star assessment of a player's overall ability.
_Avoid_: Rank, leaderboard points

**Open play session**:
A scheduled period of recreational doubles play with attendance, courts, and shared game rules.
_Avoid_: Tournament, reservation

**Attendance**:
A player's participation in a session, including repeated check-ins, rests, and checkouts.
_Avoid_: Account activity

**Waiting queue**:
The shared ordered pool of eligible players waiting for the next available court.
_Avoid_: Court-specific queue

**Assignment**:
A reservation of four players in two doubles teams on a court before their game begins.
_Avoid_: Playing, completed game

**Match**:
One doubles game on one court, with two teams and a final result or an explicit cancellation or abandonment.
_Avoid_: Rally, tournament round

**Rotation**:
The return of eligible finished players to the queue and assignment of the next eligible group to an available court.
_Avoid_: Whole-session reshuffle

**Closing session**:
A session accepting no new games while games already in progress may finish.
_Avoid_: Completed session, paused session

**Leaderboard rank**:
A competitive position based on completed-game wins, win percentage, and point differential, shared when results tie.
_Avoid_: Skill rating
