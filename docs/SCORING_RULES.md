# Final scoring

MatchService records final scores only. Each match snapshots target, win-by-two, cap, and one-point cap rule at assignment. Later session defaults never alter an existing match's rules.

Both scores must be nonnegative integers. A tie never completes a match. Valid uncapped target-11, win-by-two results include 11–0, 11–7, 11–9, 12–10, and 15–13. Invalid results include 10–8, 11–10, 12–9, and 15–12.

ScoreValidationService requires the final score to meet an ending condition and the score immediately before the winning point not to have met it. This enforces earliest termination: above target, an uncapped win-by-two result has exactly two points of margin. Without win-by-two, the winner reaches target exactly and the loser stays below target.

A cap must be at least target; neither score may exceed it. A one-point margin at the cap is legal only when explicitly enabled. Strict two-point caps can leave a game unable to end at a one-point margin; resolve through abandonment rather than fabricating a result. The form supports target 11, 15, or 21 and bounded numeric input.

Only an in-progress match completes. Duplicate submissions reject without rotating. Completing writes winner/time/duration, releases court/player reservations, applies checkout/rest flags, returns eligible players to the queue, then fills available courts if the session remains active. Other ongoing courts are untouched.

Administrator corrections require a reason and preserve old/new values in match_result_audits. Current completed rows drive statistics, so corrections update reports/ranks without a second rotation. Cancelled and abandoned matches retain reasons and never gain invented scores or competitive credit.
