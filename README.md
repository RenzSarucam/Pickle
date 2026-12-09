# Pickle Geng

**Play. Shuffle. Repeat.** Staff-operated pickleball open play with fair court rotation, final scores, attendance history, player statistics, and XLSX reports.

## Requirements

PHP 8.3.37+, 8.4.28+, or 8.5.13+ with the matching PDO MySQL/PostgreSQL driver, mbstring, DOM/XML, fileinfo, curl, ZIP, and GD; Composer; Node 22+; MySQL 8 with InnoDB or PostgreSQL 17. PHP 8.4.27 is temporarily allowed for the existing Vercel runtime at the user's request. This project currently uses Laravel 12, Livewire 4, Tailwind 4, Alpine (bundled by Livewire), Chart.js, Lucide, Inter, PhpSpreadsheet, and PHPUnit. Commit and deploy the lockfiles.

For the selected Supabase PostgreSQL + Vercel deployment, follow [the deployment guide](docs/SUPABASE_SETUP.md). Vercel uses a community PHP 8.4 runtime without Docker, private shared object storage, and an external every-minute scheduler. Database migrations and cloud storage are verified; the actual Vercel deployment must still be checked.

The workstation now uses PHP 8.3.37 for CLI, XAMPP Apache, Composer, and Reverb. Vercel stays on PHP 8.4.27 for now, as requested; Composer allows that exact patch without faking the platform version. See [the upgrade evidence and rollback notes](docs/PHP_UPGRADE.md). Laravel remains 12.75.0. Use a currently supported patch release in production; see the [official support policy](https://laravel.com/php/docs/13.x/releases).

## Installation

From the project directory:

```powershell
Copy-Item .env.example .env
$env:PHP_INI_SCAN_DIR = Join-Path (Get-Location) 'tools/php'
$env:COMPOSER_CACHE_DIR = Join-Path (Get-Location) '.cache/composer'
composer install
npm.cmd ci
php artisan key:generate
```

Do not overwrite an existing `.env` or regenerate an established application's key. On this Windows host, the PHP 8.3.37 base php.ini enables GD and the database drivers; `tools/php` holds project overrides without loading those extensions twice. Use the same `PHP_INI_SCAN_DIR` in every PHP/Composer/server terminal. `tools/php.ps1` and `tools/composer.ps1` share runtime selection through `tools/php-runtime.ps1`; the ignored `.runtime/php-runtime.json` selects this workstation's PHP executable, falling back to PATH on other machines. Respect your machine's script execution policy.

Create a new MySQL database and a dedicated application user with privileges on that database only. Set the following in `.env`, using your own credentials:

```dotenv
APP_NAME="Pickle Geng"
APP_ENV=local
APP_URL=http://127.0.0.1:8765
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pickle_geng
DB_USERNAME=pickle_geng
DB_PASSWORD=
SESSION_DRIVER=database
```

Set `DB_PASSWORD` privately; an empty value above is a template, not a recommended credential. Never commit `.env`. Database timestamps are UTC; the UI and date filters use Asia/Manila.

```powershell
php artisan migrate
php artisan storage:link
php artisan pickle:admin
npm.cmd run build
```

`pickle:admin` prompts for name, email, and a hidden password of at least 12 characters containing letters and numbers. No public registration or default production credentials exist. Migrations preserve historical records. Never run `migrate:fresh` against application data.

## Start

```powershell
$env:PHP_INI_SCAN_DIR = Join-Path (Get-Location) 'tools/php'
php artisan serve --host=127.0.0.1 --port=8765 --no-reload
```

Open http://127.0.0.1:8765 and sign in with the administrator you created. For asset development, run `npm.cmd run dev` in another terminal. Production uses `npm.cmd run build`, not the Vite development server.

Run the scheduler in a second development terminal:

```powershell
php artisan schedule:work
```

Production cron, once per minute:

```cron
* * * * * cd /path/to/pickle-geng && php artisan schedule:run >> /dev/null 2>&1
```

`php artisan pickle:reconcile-sessions` can also be run manually. Every relevant action independently enforces expiration.

## Optional development demo

Only after creating your own administrator in a local environment:

```powershell
php artisan db:seed --class=DemoSeeder
```

This explicitly creates 24 fictional players, two completed historical sessions, and one active 18-player/three-court/three-hour balanced session. It refuses production and refuses to interrupt an existing active session. Re-running it does not duplicate the named demo. Default `db:seed` creates no users or fake operational data.

The development QA preview uses a separate ignored `.runtime/qa.sqlite`, created by `php tools/qa-setup.php`. Its generated credentials are stored only in ignored local runtime storage. This helper always targets that QA database; it does not configure the normal application. Never expose a QA preview publicly. Remove the helper from a production artifact if deployment does not exclude development tools.

## Verification

```powershell
$env:PHP_INI_SCAN_DIR = Join-Path (Get-Location) 'tools/php'
php artisan test
npm.cmd run build
composer check-platform-reqs
composer audit
npm.cmd audit
```

Fast tests explicitly use a disposable in-memory SQLite database. MySQL-specific transactions and process races use `phpunit.mysql.xml`; see [TESTING.md](docs/TESTING.md) for safe configuration. The portable MySQL used during development lives only under ignored `.runtime`, listens on 127.0.0.1:33076, and uses generated credentials. It is not a production service.

## Deployment

Use a compatible PHP host with MySQL, HTTPS, cron, and persistent uploads. Sites/Cloudflare Worker hosting does not run this PHP/MySQL application.

1. Back up the database, `.env`/application key, and `storage/app/public` before release.
2. Deploy source and lockfiles, excluding `.runtime`, caches, node_modules, test credentials, and local `.env`.
3. Run `composer install --no-dev --prefer-dist` and `npm ci && npm run build` in the release directory. Confirm platform checks; never ignore missing extensions.
4. Supply secrets externally. Set `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, and MySQL credentials.
5. Point the web document root at `public/`. Permit writes only to `storage` and `bootstrap/cache`; configure `storage:link` and persistent uploads.
6. Run `php artisan migrate --force`, `php artisan optimize`, and configure the scheduler. Create the initial administrator interactively once.
7. Verify login, player upload, session start, scoring, expiration, reports, and logs before opening access. Install no demo data.

Optimized Composer classmap generation stalled on the development workstation; ordinary autoload works. Verify `composer dump-autoload -o` independently on the deployment host. Do not claim that workstation behavior proves a production optimized build.

## Backup and restore

Schedule a consistent MySQL backup using `mysqldump --single-transaction --routines --triggers` and a protected option file or secret manager, never a password in shell history. Back up uploads and securely retain the matching application key. Encrypt backups, restrict access, and keep off-host copies.

Test restoration into a new isolated database and upload directory. Restore the matching environment/key, run normal migrations if needed, and verify attendance totals, completed games, score audits, rankings, and report downloads. Switch traffic only after verification. Do not overwrite a live database for a restore test.

## Documentation

- [User guide](docs/USER_GUIDE.md)
- [Architecture](docs/ARCHITECTURE.md), [database](docs/DATABASE_SCHEMA.md), [design system](docs/DESIGN_SYSTEM.md)
- [Shuffle](docs/SHUFFLE_ALGORITHM.md), [scoring](docs/SCORING_RULES.md), [testing](docs/TESTING.md)
- [Implementation status](docs/IMPLEMENTATION_STATUS.md), [QA evidence](docs/QA_REPORT.md)
- [Full requirements](docs/PRD.md), [approved implementation plan](docs/IMPLEMENTATION_PLAN.md)
