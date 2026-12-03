param([Parameter(ValueFromRemainingArguments=$true)][string[]]$Arguments)
$projectRoot = Split-Path $PSScriptRoot -Parent
$env:PHP_INI_SCAN_DIR = Join-Path $PSScriptRoot 'php'
$env:COMPOSER_CACHE_DIR = Join-Path $projectRoot '.cache/composer'
& composer @Arguments
exit $LASTEXITCODE
