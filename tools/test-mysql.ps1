param([Parameter(ValueFromRemainingArguments=$true)][string[]]$Arguments)
$projectRoot=Split-Path $PSScriptRoot -Parent
$credentials=Get-Content -Raw -LiteralPath (Join-Path $projectRoot '.runtime/mysql-credentials.json') | ConvertFrom-Json
if ($credentials.database -notlike '*_test') { throw 'Refusing non-test database' }
$env:PHP_INI_SCAN_DIR=Join-Path $PSScriptRoot 'php'
$env:APP_ENV='testing'
$env:DB_CONNECTION='mysql'
$env:DB_HOST=$credentials.host
$env:DB_PORT=[string]$credentials.port
$env:DB_DATABASE=$credentials.database
$env:DB_USERNAME=$credentials.username
$env:DB_PASSWORD=$credentials.password
& php artisan migrate --force
if($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
& php vendor/phpunit/phpunit/phpunit --configuration phpunit.mysql.xml @Arguments
exit $LASTEXITCODE
