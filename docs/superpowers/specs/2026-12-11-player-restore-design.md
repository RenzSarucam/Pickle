# Restore archived players

User request: add a Restore control so an administrator can return archived players from the application's UI. The existing manual reactivation of Thea is already complete; this feature changes future self-service operations.

Use the existing Players card and archived/all filters. For archived players, show an admin-only Restore action beside Edit, with an existing-theme restore icon, 44px target, pending label and disabled duplicate submissions. Restoration is reversible, so use one click and a toast rather than another dialog. Keep the current filter; the restored player disappears from Archived and appears under Active. In All, the badge updates to Available. When removal would lose keyboard focus, return focus to the status filter.

PlayerService::restore(int $playerId, User $actor): void checks current active admin authorization and locks control then player, matching archive. Restore only the active flag and update timestamp; keep names, stars, photos, notes, identity and history. Repeated restoration of an active player is a no-op. Soft-deleted/missing records remain unavailable. Never enroll the player or add a queue entry automatically.

Scope is a small extension of established controls. No schema/dependencies/new operational records, bulk restore, new page, or automatic production reactivation. Verify existing authorization, preservation, archive/restore/filter behavior, actual browser focus/pending/recovery, all six PRD widths/both themes, and build. Feature code remains local until deployed.
