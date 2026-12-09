param([Parameter(ValueFromRemainingArguments=$true)][string[]]$Arguments)
. (Join-Path $PSScriptRoot 'php-runtime.ps1')
$credentials=Get-Content -Raw -LiteralPath (Join-Path $projectRoot '.runtime/mysql-credentials.json') | ConvertFrom-Json
if ($credentials.database -notlike '*_test') { throw 'Refusing non-test database' }
$env:PHP_INI_SCAN_DIR=Join-Path $PSScriptRoot 'php'
$env:APP_ENV='testing'
$env:DB_URL=''
$env:APP_CONFIG_CACHE='.runtime/phpunit-config-disabled.php'
$env:DB_CONNECTION='mysql'
$env:DB_HOST=$credentials.host
$env:DB_PORT=[string]$credentials.port
$freshDatabase=& php (Join-Path $PSScriptRoot 'mysql-test-database.php')
if($LASTEXITCODE -ne 0 -or $freshDatabase -notmatch '^pickle_[a-f0-9]+_test$') { throw 'Failed to provision an isolated database' }
$env:DB_DATABASE=$freshDatabase
$env:DB_USERNAME=$credentials.username
$env:DB_PASSWORD=$credentials.password
& php (Join-Path $PSScriptRoot 'mysql-migrate.php')
if($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
& php vendor/phpunit/phpunit/phpunit --configuration phpunit.mysql.xml @Arguments
exit $LASTEXITCODE
