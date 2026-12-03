# Supabase / Vercel implementation review

One fresh independent reviewer examined the uncommitted PostgreSQL, scheduler, storage, and container changes. Two P2 issues were identified and addressed:

1. **S3 temporary object retention:** Livewire skips its ordinary stale-upload cleanup on S3. Added `TemporaryUploadCleanup`, called by the protected scheduler, using a shared cache lock and daily completion key. It deletes only objects older than one day under `livewire-tmp/`. A regression test first failed, then passed; recent temporary and permanent player objects are retained.
2. **Production pagination CSS:** The frontend build originally lacked the vendor templates named by Tailwind sources. The container asset stage now copies Laravel and Livewire pagination templates from the dependency stage, and CSS explicitly scans both. Dependency stage precedes the asset stage.

The reviewer reported no further correctness findings in one-shot PostgreSQL parameter binding, test isolation, bearer checks, media signing, secret exclusions, or startup behavior.

Additional integration findings fixed during implementation:

- Emulated PDO parameters rendered Laravel booleans as integer SQL literals, causing PostgreSQL write failures. Native one-shot parameters preserve PostgreSQL type inference while avoiding named prepared statements. A PostgreSQL-only regression verifies true/false round trips and that no named statement remains.
- PostgreSQL physical row order changed after updates. Exported games are explicitly sorted by game number; the existing concurrent snapshot test passes without weakening its assertions.

Verification after the changes:

- PostgreSQL: **83 tests, 375 assertions passed**, including separate-process races and concurrent workbook capture.
- SQLite: **80 passed, 1 PostgreSQL-specific test skipped, 338 assertions**.
- Production Vite build passed; Composer validation and Pint checks passed.
- Live Supabase: read-only PDO/Laravel queries including boolean parameters passed; verified session-mode migration completed with no existing public tables, singleton control row present, staff/player counts zero.

The final Debian-based container image built successfully after initial Alpine download/extraction failures. Under a read-only root filesystem with temporary writable storage, HTTP checks passed health, real PostgreSQL login, seven staff routes, scheduler authorization/execution, production pagination CSS, and private-file exclusion. Cloud S3 uploads and actual Vercel deployment remain separate unverified gates. No public deployment has been claimed. See `SUPABASE_SETUP.md` for current deployment steps and pending user credentials/dashboard actions.
