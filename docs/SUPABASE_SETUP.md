# Supabase and Vercel without Docker

The user explicitly chose **Vercel hosting and no Docker locally or in the application deployment setup**. Supabase remains the database and private file storage provider. The earlier Container and alwaysdata proposals are superseded. Do not run Docker or ask the user to create an alwaysdata account.

## Verified services

- Supabase PostgreSQL schema is migrated; initial staff/player counts were zero, with no demo/local data imported.
- PostgreSQL transaction pooling uses native one-shot parameters, named prepares disabled, and SSL required. Prior full PostgreSQL suite: 83 tests / 375 assertions, including process races and consistent reports.
- Private Supabase S3 storage passed actual upload, read, signed download, and deletion of the dedicated test object.
- Existing local `.env` and data are preserved. Filled database/storage credentials are in ignored `.env.supabase` and `.env.vercel`.

## Runtime and build

December 9 runtime decision: the live site's health response reports PHP 8.4.27, and the user chose to retain it for now. Composer explicitly allows that exact patch alongside patched PHP branches; the real platform check remains enabled. Local PHP/XAMPP/Composer/Reverb remain on 8.3.37. The deferred hosted security update still needs a patched runtime artifact. See [PHP_UPGRADE.md](PHP_UPGRADE.md) for evidence and the temporary exception.

`vercel.json` uses **vercel-php@0.8.0 (PHP 8.4)**, a community-maintained runtime, not official Vercel PHP support. The maintainer's PHP 8.4 demo currently reports GD enabled and PDO PostgreSQL available. The README extension list is incomplete; actual cloud deployment remains the final compatibility check.

All requests go to `api/index.php`. Laravel handles application routes; only allowlisted canonical files beneath `public/build` are served directly with correct content types and immutable cache headers. This avoids a race between separate static builders and the PHP build hook. Framework caches, compiled views, and report files use writable temporary storage. Sessions/cache use PostgreSQL; permanent and temporary uploads use shared private S3 storage.

The runtime installs production Composer dependencies. Our Composer `vercel` hook explicitly checks real platform requirements (the runtime installer itself bypasses them), discovers packages, installs locked Node dependencies, and builds assets after vendor pagination templates exist. No migrations, administrator creation, app-key generation or demo data occur in builds or requests.

Docker deployment files were removed. Optional historical PostgreSQL Docker test utilities are not part of deployment and must not be run under the user's current preference. Native PHP and the SQLite suite verify local changes without Docker.

## Vercel dashboard steps

1. Add New > Project > import `RenzSarucam/Pickle`.
2. Select branch `build/pickle-geng` after the updated no-Docker commit is pushed.
3. Choose Framework Preset **Other**, not Container or Vite. Keep the repository root as the Root Directory. Do not set a static output directory or an npm build override; the PHP runtime's Composer hook handles the build.
4. Under Environment Variables import the private `.env.vercel` into **Production**. Never paste its secrets into chat. Confirm database/S3 credentials and the stable app key. Set `APP_URL` to the actual HTTPS project domain; redeploy after URL/environment changes.
5. Deploy. Inspect build logs: the explicit Composer platform check must pass, including GD, PostgreSQL, ZIP and XML. Do not disable this check to work around a missing extension.
6. Verify `/up`, `/login`, actual staff login, Livewire updates, photo/logo upload and signed display, session operations and XLSX downloads. Local PHP success does not prove cloud runtime size or compatibility.

Do not give production secrets to untrusted preview branches. No publicly deployed application has been verified yet.

## First administrator

Run privately in PowerShell from the workspace:

```powershell
$env:PHP_INI_SCAN_DIR = Join-Path (Get-Location) 'tools/php'
php artisan pickle:admin --env=supabase
```

Supply name, email, and password at the prompts. This creates the real initial Supabase administrator. No default account/password exists.

## Scheduler

After the deployment URL exists, configure a trusted scheduler to send **POST** once per minute to:

```text
https://YOUR-PROJECT.vercel.app/internal/reconcile
Authorization: Bearer <SCHEDULER_SECRET from the private environment>
```

Supabase Cron with an HTTP request is an option. Keep the secret private. Missing/wrong tokens return 401; no configured server secret returns 503. Only this endpoint is exempt from CSRF. Daily-only regular Vercel Hobby Cron Jobs do not meet the required interval.

Reconciliation closes overdue sessions without user activity and cleans shared temporary objects older than one day under `livewire-tmp/`, at most daily. Permanent photos/logos are outside that cleanup prefix.

## Local verification without Docker

```powershell
$env:PHP_INI_SCAN_DIR = Join-Path (Get-Location) 'tools/php'
php artisan test
npm.cmd run build
composer validate --no-check-publish
```

The API entrypoint was additionally tested using native PHP's development server against isolated local QA data. No test targets the cloud production database. Node is pinned to 22.x for Vercel.

Latest local evidence: **82 SQLite tests passed / 348 assertions**, with one PostgreSQL-only test skipped; Vite, Pint and production Composer platform checks passed. Native HTTP checks passed health, real QA login, seven staff pages, scheduler authorization/execution, production pagination CSS and private-file 404s. A fresh independent reviewer found one build-order issue, fixed by explicit root install/build no-ops so the PHP Composer hook owns the build. The published runtime0.8 package was inspected and does invoke that hook. Hosted Vercel bundle/runtime behavior still needs an actual deployment.

Keep backups of the database, private uploads, and matching application key. Existing local records/photos are not imported automatically.

## Disk cleanup status

Only the stopped Pickle verification containers and the `pickle-geng:vercel-check` image were removed. Targeted build-cache cleanup reclaimed zero bytes. Other projects' Docker resources were not removed. Windows C: remains nearly full; no global prune, Docker shutdown, or virtual disk compaction has been performed.

Sources checked December 3, 2026:

- [Community runtime and support status](https://github.com/vercel-community/php)
- [Maintainer's GD update](https://github.com/vercel-community/php/issues/481)
- [PHP 8.4 runtime demo](https://example-php-8-4.vercel.app/)
- [Supabase poolers](https://supabase.com/docs/guides/database/connecting-to-postgres)
- [Supabase S3 credentials](https://supabase.com/docs/guides/storage/s3/authentication)

## Real update notices

The existing Composer/Vercel build hook already runs `npm run build`. Vite now emits a fresh opaque release ID into `public/build/release.json` on every production build, including releases with only backend changes. Keep that generated file in the same deployed artifact as its matching application/assets; no manual version environment variable or database migration is required. The authenticated `/app/release` endpoint reads the artifact and disables browser/CDN caching. This does not rely on Vercel system-variable exposure.

Existing staff tabs that have loaded this monitor check while visible about once a minute and on focus/reconnect. A changed release shows the slim banner. Update now performs a real browser reload after pending-save/upload and edited-form checks. Later persists a 20-minute reminder for tabs with the same loaded release; storage failures use a current-tab memory fallback. There is no automatic page reload or remote deployment initiated by the button.

First rollout: deploy this monitor and have staff load that version. Subsequent deployments can then be detected by those already-open tabs. Pages opened or manually refreshed after a deployment already load the latest version. Server routes/rules are active once deployed, so maintain compatibility with existing clients/sessions; this notice does not provide per-user backend version isolation. Hosted behavior still needs normal deployment verification; local intercepted browser deployments are not a live-site test.
