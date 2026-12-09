param([Parameter(ValueFromRemainingArguments=$true)][string[]]$Arguments)
. (Join-Path $PSScriptRoot 'php-runtime.ps1')
$env:COMPOSER_CACHE_DIR = Join-Path $projectRoot '.cache/composer'
& composer @Arguments
exit $LASTEXITCODE
