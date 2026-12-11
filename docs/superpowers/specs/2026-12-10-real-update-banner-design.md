# Real deployed-version update banner

User request: real new-feature notification, Update now to refresh, and Later to remind again every 20 minutes. Use the slim navy/lime banner shown in the preview, with existing dark/light themes.

Each production Vite build emits a new opaque release ID. The authenticated page captures its initial release ID; an authenticated, active-staff, no-store endpoint reports the currently deployed release. A focused monitor checks while visible every minute and on return/reconnect. Matching versions, missing build metadata, offline/errors and malformed responses must not create false notices or reload loops.

Update now checks connectivity/version, protects pending saves/uploads and warns about visible edited forms before performing an actual browser reload. There is no simulated success and no automatic reload. Later hides the banner for 1,200,000 ms; the reminder deadline survives Livewire navigation and ordinary reload via local storage and synchronizes tabs on the same loaded version. Returning to a throttled/background tab shows an overdue reminder promptly. Repeated Later restarts the 20-minute period.

Scope: standard website refresh notification, not per-user backend deployment/version isolation. The new release must already be deployed; server rules and newly opened pages use the deployed release. Old tabs can be notified only after this monitor has first been deployed and loaded. Deployments must preserve compatibility for active sessions/clients; the banner does not migrate data or retry mutations.

No new database schema, demo records, dependencies, push, or deployment. Saved players/games/scores and authoritative timer instants remain untouched.
