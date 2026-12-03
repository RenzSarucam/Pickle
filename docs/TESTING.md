# Testing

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

Set DB_CONNECTION=mysql, DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD privately, APP_ENV=testing, and run ordinary `php artisan migrate --force` on a new isolated test database. Then:

```powershell
php vendor/phpunit/phpunit/phpunit --configuration phpunit.mysql.xml
```

The local portable MySQL credentials generated for this session are ignored in `.runtime/mysql-credentials.json`. `tools/test-mysql.ps1` loads them without printing them and runs the migration/suite. Do not copy those credentials into production. No existing XAMPP databases were accessed. `tools/mysql-setup.php` creates only the local bootstrap SQL; starting the portable server is an explicit development operation, not a system service.

Concurrency tests start two PHP processes with separate connections and a readiness barrier. Races exercise activation, assignment, duplicate final score, and swap versus start. Assertions inspect persisted reservations, participant uniqueness, one completion/rotation, and finalization.

## Browser QA

The in-app browser JavaScript tool was not exposed. Standalone Playwright uses installed Chrome as a documented fallback. `tools/qa-setup.php` prepares a separate ignored QA SQLite database and generated local-only staff credentials. Start the server with DB_DATABASE pointed explicitly at that QA database, then:

```powershell
node tools/browser-qa.mjs
node tools/browser-workflow.mjs
```

The first checks 11 major routes at widths 375/390/768/1024/1440/1920 in dark/light, records HTTP/overflow/images/console results and screenshots. The second mutates QA fixtures to verify scoring errors, legal rotation, start, theme persistence, registration/stars/search. It must never target production. Screenshots, credentials and reports remain under ignored `.runtime`; summarized evidence belongs in QA_REPORT.

Test-first evidence and decisions are summarized in EXECUTION_LEDGER. Browser capture alone does not establish visual quality; inspect representative screenshots and correct observed problems. All reported pass counts must come from actual executed commands.
