param([Parameter(ValueFromRemainingArguments=$true)][string[]]$Arguments)
$projectRoot = Split-Path $PSScriptRoot -Parent
$credentials = Get-Content -Raw -LiteralPath (Join-Path $projectRoot '.runtime/pgsql-credentials.json') | ConvertFrom-Json
$env:PHP_INI_SCAN_DIR = Join-Path $PSScriptRoot 'php'
$env:APP_ENV = 'testing'
$env:DB_URL = ''
$env:APP_CONFIG_CACHE = '.runtime/phpunit-config-disabled.php'
$env:DB_CONNECTION = 'pgsql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '55432'
$env:DB_SSLMODE = 'disable'
$freshDatabase = & php (Join-Path $PSScriptRoot 'pgsql-test-database.php')
if ($LASTEXITCODE -ne 0 -or $freshDatabase -notmatch '^pickle_[a-f0-9]{16}_test$') { throw 'Failed to provision an isolated database' }
$env:DB_DATABASE = $freshDatabase
$env:DB_USERNAME = $credentials.username
$env:DB_PASSWORD = $credentials.password
& php (Join-Path $PSScriptRoot 'pgsql-migrate.php')
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
& php vendor/phpunit/phpunit/phpunit --configuration phpunit.pgsql.xml @Arguments
exit $LASTEXITCODE
