# Pickle Geng

**Play. Shuffle. Repeat.**

Run recreational doubles pickleball sessions from check-in to the final score. Pickle Geng gives staff one place to manage players, assign courts fairly, track session time, and share results.

Built with **Laravel 12 · Livewire 4 · Tailwind CSS 4 · Alpine.js · Chart.js**.

[Features](#features) · [Local setup](#local-setup) · [Run locally](#run-locally) · [Verification](#verification) · [Deployment](#deployment) · [Documentation](#documentation)

## Features

| Area | What you can do |
| --- | --- |
| Player directory | Register players, track skill stars, crop profile photos, search records, and preserve history when archiving. |
| Attendance and queue | Check players in, manage rest and checkout, and keep the oldest eligible queue entries first. |
| Courts and rotation | Choose from three shuffle modes, adjust unstarted assignments, and rotate each court independently after a game. |
| Scoring | Record legal Team A / Team B final scores using the game's frozen rules; audit administrator corrections. |
| Session timer | Track a persistent countdown, extend sessions, and let ongoing games finish when time expires. |
| Statistics and reports | Explore completed-game statistics, export real XLSX reports, and download rankings as PNG images. |
| Staff workspace | Use administrator and facilitator roles, responsive navigation, and persistent dark/light themes. |

Players do not need accounts. Administrators manage staff and settings; facilitators run sessions. See the [user guide](docs/USER_GUIDE.md) for permissions and day-to-day workflows.

## At a glance

**Create a session → Check players in → Shuffle and assign → Start games → Record scores → Rotate and repeat.**

Waiting players get priority over returning players. Only completed matches count toward competitive statistics. Timestamps are stored in UTC; dates, times, and filters use **Asia/Manila**.

## Requirements

| Dependency | Requirement |
| --- | --- |
| PHP | 8.3.37+, 8.4.28+, or 8.5.13+ within the ranges in `composer.json` |
| PHP extensions | Matching PDO MySQL/PostgreSQL driver, mbstring, DOM/XML, fileinfo, curl, ZIP, and GD |
| Composer | Install the locked PHP dependencies |
| Node.js | 22.x, with npm |
| Database | MySQL 8 with InnoDB, or PostgreSQL 17 |

The interface uses Inter and Lucide; spreadsheet exports use PhpSpreadsheet. Alpine is bundled by Livewire. Commit and deploy both lockfiles.

For **Supabase PostgreSQL + Vercel**, follow the [dedicated deployment guide](docs/SUPABASE_SETUP.md). This setup uses a community PHP 8.4 runtime, private shared object storage, and an external scheduler that runs every minute. Database migrations and cloud storage are verified; the actual Vercel deployment must still be checked.

<details>
<summary>Current workstation and hosted PHP exception</summary>

The workstation uses PHP 8.3.37 for CLI, XAMPP Apache, Composer, and Reverb. Vercel remains on PHP 8.4.27 at the user's request; Composer explicitly allows that exact patch without faking the platform version. Laravel remains 12.75.0. See the [upgrade evidence and rollback notes](docs/PHP_UPGRADE.md).

</details>

## Local setup

Run these commands in **PowerShell**, from the project directory.

### 1. Install dependencies

For a fresh checkout without an existing `.env`:

```powershell
Copy-Item .env.example .env
$env:PHP_INI_SCAN_DIR = Join-Path (Get-Location) 'tools/php'
$env:COMPOSER_CACHE_DIR = Join-Path (Get-Location) '.cache/composer'
composer install
npm.cmd ci
php artisan key:generate
```

Do not overwrite an existing `.env` or regenerate an established application's key. On this Windows host, the PHP 8.3.37 base php.ini enables GD and the database drivers; `tools/php` holds project overrides without loading those extensions twice. Use the same `PHP_INI_SCAN_DIR` in every PHP/Composer/server terminal. `tools/php.ps1` and `tools/composer.ps1` share runtime selection through `tools/php-runtime.ps1`; the ignored `.runtime/php-runtime.json` selects this workstation's PHP executable, falling back to PATH on other machines. Respect your machine's script execution policy.

### 2. Configure the database

Create a new MySQL database and a dedicated application user with privileges on that database only. Set the following in `.env`, using your own credentials. For PostgreSQL, use the [Supabase guide](docs/SUPABASE_SETUP.md).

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

### 3. Prepare the application

```powershell
php artisan migrate
php artisan storage:link
php artisan pickle:admin
npm.cmd run build
```

`pickle:admin` prompts for name, email, and a hidden password of at least 12 characters containing letters and numbers. No public registration or default production credentials exist. Migrations preserve historical records. Never run `migrate:fresh` against application data.

## Run locally

### Application server

```powershell
$env:PHP_INI_SCAN_DIR = Join-Path (Get-Location) 'tools/php'
php artisan serve --host=127.0.0.1 --port=8765 --no-reload
```

Open [Pickle Geng locally](http://127.0.0.1:8765) and sign in with the administrator you created. For asset development, run `npm.cmd run dev` in another terminal. Production uses `npm.cmd run build`.

### Session scheduler

Run the scheduler in a second development terminal, with the same `PHP_INI_SCAN_DIR` configuration:

```powershell
php artisan schedule:work
```

Production cron, once per minute:

```cron
* * * * * cd /path/to/pickle-geng && php artisan schedule:run >> /dev/null 2>&1
```

`php artisan pickle:reconcile-sessions` can also be run manually. Every relevant action independently enforces expiration.

## Application update notices

Production builds also generate `public/build/release.json`. Deploy it together with the matching build assets and application code. Already-open staff tabs check for a changed release and offer **Update now** or a **20-minute Later reminder**; newly opened pages use the current deployment. The first rollout must be loaded before future-release notices can work. See the [user guide](docs/USER_GUIDE.md) for refresh and unsaved-input behavior.

## Optional development demo

<details>
<summary>Create local demo data or use the isolated QA preview</summary>

Only after creating your own administrator in a local environment:

```powershell
php artisan db:seed --class=DemoSeeder
```

This explicitly creates 24 fictional players, two completed historical sessions, and one active 18-player/three-court/three-hour balanced session. It refuses production and refuses to interrupt an existing active session. Re-running it does not duplicate the named demo. Default `db:seed` creates no users or fake operational data.

The development QA preview uses a separate ignored `.runtime/qa.sqlite`, created by `php tools/qa-setup.php`. Its generated credentials are stored only in ignored local runtime storage. This helper always targets that QA database; it does not configure the normal application. Never expose a QA preview publicly. Remove the helper from a production artifact if deployment does not exclude development tools.

</details>

## Verification

Run the application tests, production asset build, platform checks, and dependency audits:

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

For **Supabase + Vercel**, use [SUPABASE_SETUP.md](docs/SUPABASE_SETUP.md) for its serverless database, storage, and scheduling configuration.

For a **traditional PHP host**, use MySQL, HTTPS, cron, and persistent uploads. Sites/Cloudflare Worker hosting does not run this PHP/MySQL application.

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

| Guide | Read it for |
| --- | --- |
| [User guide](docs/USER_GUIDE.md) | Staff permissions and running an open play session |
| [Architecture](docs/ARCHITECTURE.md) · [Database schema](docs/DATABASE_SCHEMA.md) | Application structure and persisted records |
| [Design system](docs/DESIGN_SYSTEM.md) | Theme, typography, and interface conventions |
| [Shuffle algorithm](docs/SHUFFLE_ALGORITHM.md) · [Scoring rules](docs/SCORING_RULES.md) | Queue fairness, team assignment, and legal results |
| [Testing](docs/TESTING.md) · [QA evidence](docs/QA_REPORT.md) | Isolated test databases, concurrency checks, and recorded verification |
| [Supabase + Vercel](docs/SUPABASE_SETUP.md) · [PHP upgrade](docs/PHP_UPGRADE.md) | Hosting setup, runtime evidence, and rollback notes |
| [Requirements](docs/PRD.md) · [Implementation plan](docs/IMPLEMENTATION_PLAN.md) | Version 1 scope and approved work |
| [Implementation status](docs/IMPLEMENTATION_STATUS.md) · [Execution ledger](docs/EXECUTION_LEDGER.md) | Completed work, follow-ups, and verification limits |

---

Copyright © 2026 Renz Carljansen Sarucam.
