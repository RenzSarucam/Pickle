# Supabase and Vercel setup

## Verified database

The Singapore Supabase project is migrated. A read-only session-pooler check confirmed an empty public schema before normal migrations ran. The singleton control row exists; there are zero staff accounts and zero players. No demo or local records were imported. Existing local `.env` and data are preserved.

Both PDO and Laravel connect using SSL-required shared pooling. Use native one-shot parameterized queries with named prepares disabled. Do not enable PDO emulation: the first PostgreSQL suite proved that Laravel boolean bindings fail under emulation. The final PostgreSQL suite passed 83 tests / 375 assertions, including process races, report snapshot consistency, and shared temporary-upload cleanup. SQLite passed 80 tests / 338 assertions with one PostgreSQL-only test skipped.

Runtime endpoint: `aws-0-ap-southeast-1.pooler.supabase.com:6543`, database `postgres`, user `postgres.luyqaerexmrzndrhwfso`. Session-mode port 5432 on the same shared pooler was verified and used for migration. Passwords stay in ignored private environment files.

## Storage setup

1. Supabase dashboard: Storage > New bucket. Name: `pickle-geng`. Leave Public bucket OFF.
2. Storage settings: open S3 configuration / S3 access keys and generate server-side credentials. Copy the endpoint and region shown by the dashboard. An anon/publishable API key is not an S3 credential.
3. Privately fill `AWS_ACCESS_KEY_ID` and `AWS_SECRET_ACCESS_KEY` in local `.env.vercel`. Verify `AWS_ENDPOINT`, `AWS_DEFAULT_REGION`, and `AWS_BUCKET`. Never paste secret values in chat.
4. Verify upload, read, signed download, and deletion of one dedicated test object before deployment.

The bucket stays private; staff pages use signed URLs. Livewire temporary uploads use shared S3 storage so separate function instances can handle upload and save. The protected scheduler cleans objects older than one day under `livewire-tmp/`, at most daily, without touching player photos or logos.

## First administrator

Run interactively from the workspace in PowerShell:

```powershell
$env:PHP_INI_SCAN_DIR = Join-Path (Get-Location) 'tools/php'
php artisan pickle:admin --env=supabase
```

Enter name, email, and a private password at the prompts. This creates a real administrator in Supabase. Keep the app key stable and do not seed demo data.

## Vercel deployment

`Dockerfile.vercel` and `vercel.json` select Vercel's official Container framework preset, currently beta. The image packages PHP 8.4/FrankenPHP, required extensions, Laravel and compiled frontend assets. Vendor pagination templates are present during Tailwind compilation. Build/startup never run migrations, create accounts, or seed data.

1. Commit the reviewed changes locally; push the chosen branch when authorized. Current remote: `RenzSarucam/Pickle`, branch `build/pickle-geng`.
2. Vercel: Add New > Project > import that repository. Select the branch containing the new deployment files. Confirm framework Container, not Vite. Do not override the build command or static output directory; the Dockerfile handles the build.
3. Import the filled private `.env.vercel` into Vercel Production environment variables. Set `APP_URL` to the actual HTTPS project domain. The private file already contains the stable app key, database password, and generated scheduler secret. Keep production secrets out of untrusted previews.
4. Redeploy after environment changes. Verify `/up`, login, real photo/logo uploads, signed display, session actions, and XLSX downloads before inviting users.

There is no local authenticated Vercel project yet. A logged-in Vercel website does not give this terminal deployment access. No public deployment URL is verified.

## Every-minute scheduler

Configure a trusted scheduler (for example Supabase Cron with an HTTP request) to POST once per minute to:

```text
https://YOUR-PROJECT.vercel.app/internal/reconcile
Authorization: Bearer <SCHEDULER_SECRET from the private environment>
```

Keep the token private. Missing/wrong authorization returns 401; a missing server secret returns 503. Only this route is exempt from CSRF checks. Normal staff forms retain CSRF protection. Regular Vercel Hobby Cron Jobs are daily and do not meet the one-minute requirement. Configure the destination after deployment, then verify an expired session closes without staff activity.

## Local verification

```powershell
$env:PHP_INI_SCAN_DIR = Join-Path (Get-Location) 'tools/php'
php tools/setup-pgsql.php
powershell -NoProfile -ExecutionPolicy Bypass -File tools/test-pgsql.ps1
php artisan test
npm.cmd run build
docker build -f Dockerfile.vercel -t pickle-geng:vercel-check .
```

Docker Desktop must be running. Each PostgreSQL suite uses a fresh random database on a labelled localhost:55432 container; tests never target Supabase. Guards reject cloud targets and cached database config. Secrets, runtime files, existing uploads and developer credentials are excluded from Docker and Vercel upload contexts.

Initial Alpine attempts hit dependency-download and package-extraction errors. The final Debian-based image built successfully. With a read-only root filesystem and writable temporary storage, HTTP checks passed health, real PostgreSQL login, seven staff routes, scheduler authorization/execution, production pagination CSS, and exclusion of private source files. Cloud S3 uploads and actual Vercel deployment remain to verify.

Back up the database, uploads, and matching app key for useful recovery. Old local data/photos are not automatically copied to Supabase.

Sources checked December 3, 2026:

- [Supabase poolers](https://supabase.com/docs/guides/database/connecting-to-postgres)
- [PHP one-shot parameters](https://www.php.net/manual/en/class.pdo-pgsql.php)
- [Supabase S3 keys](https://supabase.com/docs/guides/storage/s3/authentication)
- [Supabase bucket creation](https://supabase.com/docs/guides/storage/buckets/creating-buckets)
- [Vercel containers](https://vercel.com/docs/functions/runtimes/container)
- [Vercel PHP deployment](https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker)
