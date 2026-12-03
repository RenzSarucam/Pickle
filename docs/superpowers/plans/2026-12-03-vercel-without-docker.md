# Vercel without Docker

The user explicitly retained Vercel and requires no Docker locally or in deployment. Supabase PostgreSQL and private S3 storage remain unchanged and already verified. Existing native implementation approval is preserved.

## Design

Use `vercel-php@0.8.0` (PHP 8.4), a community runtime. The maintainer's PHP 8.4 demo currently reports GD enabled and PDO PostgreSQL available. Composer's production platform check must run explicitly because the runtime's own installer ignores platform requirements. Keep PhpSpreadsheet and every application feature.

All traffic enters `api/index.php`. Serve only allowlisted build assets from their canonical public build directory with correct MIME/CDN cache headers; reject traversal and missing assets. Laravel serves application routes. Scratch storage and framework caches live in `/tmp`; PostgreSQL stores sessions/cache and Supabase S3 stores permanent and temporary uploads.

Build assets through the runtime's Composer `vercel` hook after production dependencies are installed, so vendor pagination classes are scanned. No key generation, migrations, accounts, or seed data during builds. Remove root Container files and select Vercel Other preset. No new disk-heavy downloads or Docker invocations.

## Tasks

- [x] Asset-serving tests observed failing and then passing, including traversal protection.
- [x] Add PHP entrypoint, temporary runtime bootstrap, build hook and explicit platform checks; replace Container config and remove Docker deployment files.
- [x] Verify local native-PHP HTTP login/pages/assets/scheduler, SQLite regression suite, Vite build, format and Composer configuration.
- [x] One independent review; fix important findings, record evidence and push verified changes to the existing branch.
- [ ] Guide user to Vercel Other preset, production environment import and actual deployed integration checks. Do not claim cloud compatibility based on local PHP alone.

Sources: [runtime source](https://github.com/vercel-community/php), [maintainer GD update](https://github.com/vercel-community/php/issues/481), [PHP 8.4 demo](https://example-php-8-4.vercel.app/).

Evidence: 82 SQLite tests / 348 assertions passed with one PostgreSQL-specific skip; Vite, Pint and Composer production platform checks passed. All native PHP HTTP checks passed. The review's build-order finding was addressed with explicit root no-op commands. Request path normalization fixed the native server's requested-file PHP_SELF behavior. Cloud Vercel deployment is pending; no container checks or PostgreSQL Docker suite were rerun.
