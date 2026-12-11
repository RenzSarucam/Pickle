# Testing

Current workstation runtime: PHP 8.3.37. `tools/php.ps1` and `tools/composer.ps1` share `tools/php-runtime.ps1`, which selects the ignored local runtime configuration (or PATH elsewhere) and applies `tools/php`. The base PHP ini now enables GD/PDO PostgreSQL; do not add duplicate extension directives. See PHP_UPGRADE.md for actual upgrade evidence and the pending hosted runtime patch.

Use the same PHP extensions as Composer. On this XAMPP host:

```powershell
$env:PHP_INI_SCAN_DIR = Join-Path (Get-Location) 'tools/php'
php artisan test
npm.cmd run build
composer check-platform-reqs
composer audit
npm.cmd audit
```

`phpunit.xml` forces SQLite `:memory:` and array sessions/cache. Tests never use the application's database. Pure scoring tests cover target/end/cap rules; workflow tests cover all required capacity cases, queue fairness, attendance, rotation, swaps, corrections, and expiration. Statistics/export tests check completed-game metrics, shared ties, Manila ranges, actual XLSX sheets, cell typing and formatting. UI tests invoke real Livewire actions. Browser checks exercise actual HTML/JavaScript.

## MySQL functional and process races

`phpunit.mysql.xml` includes unit, feature, and concurrency tests. It requires a configured MySQL database ending in `_test`, with the schema migrated first. `tests/mysql-bootstrap.php` refuses other names/drivers and prevents automatic schema resets: fast tests run in transactions against the pre-migrated test schema; process races use committed fixtures and clean up through domain operations.

Set DB_CONNECTION=mysql, DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD privately, APP_ENV=testing, and migrate a new permitted test database through `php tools/mysql-migrate.php`. This helper checks the effective connection and refuses cached/redirected configuration before migrating. Then:

```powershell
php vendor/phpunit/phpunit/phpunit --configuration phpunit.mysql.xml
```

The local portable MySQL credentials generated for this session are ignored in `.runtime/mysql-credentials.json`. `tools/test-mysql.ps1` loads them without printing them, verifies the server's data directory belongs to this workspace, provisions a brand-new `pickle_<random>_test` database, and runs guarded migrations/the suite. It never deletes an old database. Reusing a database would retain committed concurrency fixtures, so each full run gets a new one. Do not copy those credentials into production. No existing XAMPP databases were accessed. `tools/mysql-setup.php` creates only the local bootstrap SQL; starting the portable server is an explicit development operation, not a system service.

All PHPUnit application bootstraps, QA setup, MySQL migration helpers, and race workers verify the effective parsed connection before queries or migrations. The fast suite requires SQLite `:memory:`. MySQL guards accept only `pickle_geng_test` or the generated `pickle_<16 hex characters>_test`, matching the explicit host/port. Tests neutralize DB_URL and use a separate config-cache path; an active/unexpected cache fails closed. Guard tests use harmless sentinel configurations and assert no query occurs.

Concurrency tests start two PHP processes with separate connections and a readiness barrier. Races exercise activation, assignment, duplicate final score, and swap versus start. Assertions inspect persisted reservations, participant uniqueness, one completion/rotation, and finalization.

## Browser QA

The in-app browser JavaScript tool was not exposed. Standalone Playwright uses installed Chrome as a documented fallback. `tools/qa-setup.php` prepares a separate ignored QA SQLite database and generated local-only staff credentials. Start the server with DB_DATABASE pointed explicitly at that QA database, then:

```powershell
node tools/browser-qa.mjs
node tools/browser-workflow.mjs
```

The first checks 11 major routes at widths 375/390/768/1024/1440/1920 in dark/light, records HTTP/overflow/images/console results and screenshots. The second mutates QA fixtures to verify scoring errors, legal rotation, start, theme persistence, registration/stars/search. It must never target production. Screenshots, credentials and reports remain under ignored `.runtime`; summarized evidence belongs in QA_REPORT.

Test-first evidence and decisions are summarized in EXECUTION_LEDGER. Browser capture alone does not establish visual quality; inspect representative screenshots and correct observed problems. All reported pass counts must come from actual executed commands.

### Theme navigation regression

Run `node tools/browser-theme-navigation.mjs` against a separate QA server at `http://127.0.0.1:8766`, configured with `APP_ENV=local`, `DB_CONNECTION=sqlite`, `DB_DATABASE` pointing explicitly to the existing `.runtime/qa.sqlite`, empty `DB_URL`, `SESSION_DRIVER=database`, `CACHE_STORE=array`, and `APP_CONFIG_CACHE=.runtime/qa-config-disabled.php` (nonexistent cache file). Apply the `tools/php` extension configuration to the server. This script reads the ignored QA browser credentials; it must never target the normal application database or production. It changes only the QA staff theme preference.

The regression uses actual bottom navigation/More and desktop sidebar links, Back/Forward history, reloads, and saved server preferences without local storage, at all six PRD widths in both themes. It waits for `livewire:navigated` between navigation actions. Reports and screenshots are written to ignored `.runtime/theme-navigation`.

It also verifies that the theme button displays moon in dark mode and sun in light mode, hides the alternate icon, and labels the action as switching to the opposite theme after toggles, navigation, and refresh.

### Rankings PNG export

Use the same separate QA server/database configuration as the theme regression above. Run `node tools/browser-rankings-export.mjs`; it reads only ignored QA credentials and writes images/screenshots to ignored `.runtime/rankings-export`. The existing QA standings need at least 20 ranked players. No new database fixtures are inserted: layout cases use intercepted, labelled test responses. `--skip-matrix` runs the fast filter/download/edge cases without repeating viewport screenshots.

The browser test checks an actual PNG download, every ranked player's rendered name, all six widths in both themes, date-filter updates, native dialog Escape/focus, small leaderboards, 150-player pagination, long Unicode names, empty results, fresh HEAD authorization denial, and recoverable network failure. PHP coverage is in `LeaderboardImageExportTest` and `ReportExportTest`; run through Artisan with `tools/php` applied. The PNG export uses the same consistent snapshot lock and administrator authorization as XLSX. MySQL locking still requires the separate database suite; browser/SQLite success does not establish MySQL race safety.
## Player photo crop browser regression

Run `node tools/browser-player-photo.mjs` against the dedicated QA server at `http://127.0.0.1:8766` with the isolated `.runtime/qa.sqlite` database and the QA environment described above. Set `APP_URL=http://127.0.0.1:8766` on that server so persisted public photo URLs resolve to the QA server. Keep `tools/php` applied. The script reads ignored QA credentials and explicitly creates labelled QA player records with cropped photos only in this isolated QA database. Never run it against the normal application database.

Checks include invalid/corrupt images, all six widths/both themes, keyboard/pointer positioning, zoom, cancel/Escape, close/reopen state, failed upload/retry, undo, a real 512px JPEG upload, save, and persisted edit preview. Screenshots/report remain ignored under `.runtime/player-photo`. Run crop geometry tests with `node --test tests/js/photo-crop.test.mjs`.

# PostgreSQL / Supabase compatibility

The PostgreSQL suite uses a labelled Docker container bound only to `127.0.0.1:55432`. It creates a fresh random database ending in `_test` on every run. Never point it at Supabase. The database guard checks effective parsed URL, database name, exact localhost/port, and cached configuration before any test query.

```powershell
$env:PHP_INI_SCAN_DIR = Join-Path (Get-Location) 'tools/php'
php tools/setup-pgsql.php
powershell -NoProfile -ExecutionPolicy Bypass -File tools/test-pgsql.ps1
```

Credentials remain in ignored `.runtime/pgsql-credentials.json`; the Docker env file is also ignored and excluded from deployment. Tests exercise native one-shot PostgreSQL parameters (named prepares disabled), booleans, normal migrations, all domain/UI features, concurrent mutations, and consistent report snapshots. The PostgreSQL-only binding regression is deliberately skipped by the SQLite suite.

## Page loading and weak connections

Run `node tools/browser-page-loading.mjs` against the existing dedicated QA server at `http://127.0.0.1:8766`, using the isolated `.runtime/qa.sqlite` database and QA server environment above. The script reads ignored local QA staff credentials; it creates no operational records and must never target production.

The regression withholds startup CSS/JavaScript, verifies startup recovery, deliberately aborts the app bundle, checks explicit retry and keyboard focus, and captures startup/navigation at all six PRD widths in both themes. It also covers slow/canceled navigation, the mobile More dialog's native top layer, offline/reconnect/retry, failed requests, repeated navigation, Back/Forward, reduced motion, and JavaScript-disabled fallback. Expected Alpine errors during the deliberately missing app bundle are recorded separately; normal page errors must remain empty. Artifacts and the report stay ignored in `.runtime/page-loading`.

## Sign-in animation and recovery

Run `node tools/browser-login.mjs` against the dedicated isolated QA server at `http://127.0.0.1:8766` with the QA environment above. The script reads ignored QA credentials and exercises real QA sign-in/logout plus labelled intercepted failures; it must never target production or the normal application database. It checks loading geometry/centering, live-status semantics, all six widths in both themes, reduced motion of the actual moving elements, duplicate-submit protection, HTTP/network/timeout recovery, successful authentication, and native login without JavaScript. Screenshots/contact sheets and the JSON report remain ignored in .runtime.

## Session standings PNG

Run `node tools/browser-session-image-export.mjs` against the existing isolated QA server at `http://127.0.0.1:8766` with the QA environment above. It selects an existing session with completed standings from Session History; it inserts no fixtures. It verifies actual PNG bytes/filename, session metadata and player/point text, all six widths in both themes, dialog overflow, Escape/focus, empty-state recovery, and fresh HEAD authorization denial. Artifacts/report stay in ignored `.runtime/session-image-export`. Run `node tools/browser-rankings-export.mjs --skip-matrix` separately to cover the shared global renderer/preview, filters, 1/2/3/150-player layouts, long Unicode names, pagination, and network recovery. Never point either script at production. PHP coverage is in SessionImageExportTest and LeaderboardImageExportTest, run through Artisan with tools/php applied.

## Deployed-version banner and 20-minute reminder

Run `node tools/browser-app-updates.mjs` against the existing isolated QA server at `http://127.0.0.1:8766`; `--skip-matrix` runs functional/timer checks without recapturing the six widths/both themes. It uses existing ignored QA credentials. Deployment changes and a new-feature marker are labelled intercepted HTTP responses, never edits to a live release or real operational records. The test temporarily toggles/restores only the QA staff theme to exercise an actual pending Livewire action. Browser clocks advance two 20-minute reminder periods without waiting in real time.

Coverage includes matching/new/invalid/failed release checks, storage synchronization across tabs, navigation persistence, no automatic reload, repeated Later, Later canceling in-flight verification, all six widths/both themes/44px targets/reduced motion, offline protection, pending actions/native/programmatic photo uploads, edited-form cancel/accept, a real full-document reload, and storage-quota fallback. Artifacts/report remain ignored under `.runtime/app-updates`. PHP ReleaseUpdateTest checks release-file changes, missing/malformed metadata, active staff access, guest exclusion, and no-store headers through Artisan with tools/php applied. Builds must finish before browser checks start; rebuilding the asset directory during a browser run invalidates that run.

## Player archive confirmation

Run `./tools/php.ps1 artisan test --filter=PlayerArchiveDialogTest` for selection/cancel, historical preservation, stale attendance and fresh permissions. Run `node tools/browser-player-archive.mjs` only against the dedicated isolated QA server at `http://127.0.0.1:8766` with the environment documented above. Each run registers one labelled long-name QA player through the real form, tests cancellation and failures, then archives that player and verifies persistence. Never target operational data or production. Chrome captures all six widths/both themes and checks keyboard focus, Livewire navigation, reduced motion, offline/403/500/network feedback and pending duplicate/dismissal protection. Artifacts/report remain ignored in `.runtime/player-archive`.

## Restore archived players

Run `./tools/php.ps1 artisan test --filter=PlayerRestoreTest` for preserved player/history data, idempotence, no auto-check-in, fresh admin authorization and missing/deleted targets. Run `node tools/browser-player-restore.mjs` only against the isolated QA server at `http://127.0.0.1:8766` with the QA environment above. Each run registers a clearly labelled QA-only player and exercises real archive/restore at all six PRD widths/both themes, preserved fields/id, keyboard focus, pending duplicate protection, filters, reload, navigation, reduced motion and failed-network retry. It must never target normal data or production. Reports/screenshots remain ignored in `.runtime/player-restore`.
