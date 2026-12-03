# Queue and shuffle

Eligible players are waiting, active directory members without active reservations. QueueService orders by joined_queue_at, then fewer completed session games for equal timestamps, then player ID. New/returning players append behind existing entries, even with a frozen/equal clock. Unstarted cancellation restores original priority. There is one queue for all courts.

Random mode selects the oldest four before randomizing teams. Balanced mode selects the oldest four, evaluates all three doubles partitions, and minimizes absolute team-star difference; repeated teammate count then opponent count break ties. Equivalent options use injected randomness.

Similar mode examines at most the first 12. It always includes the oldest player and fills remaining slots with players bypassed at least twice, in waiting order. Other slots favor ratings close to the oldest player's rating. This bounded search and forced inclusion trade skill similarity for fairness. Queue bypass counts update transactionally; assignments remove the chosen entries and returning players start with zero bypass count.

RandomSource permits deterministic test adapters. Projected queue groups call selection without consuming pairing randomness or mutating counters, and remain labeled projected until assignment commits.

Initial Shuffle & assign enables automatic filling. Thereafter attendance changes, court additions, safe releases, and completed games fill idle courts in court-number order when at least four eligible players exist. Assigned and playing courts remain reserved. Under four eligible players leaves a court idle. Closing sessions never assign or start new games.

Manual swaps are limited to unstarted games and same-session waiting/assigned players. Replacing an assigned player restores that player's original queue time; snapshots move with the participant. Never use stars as leaderboard points.
