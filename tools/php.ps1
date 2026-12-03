param([Parameter(ValueFromRemainingArguments=$true)][string[]]$Arguments)
$env:PHP_INI_SCAN_DIR = Join-Path $PSScriptRoot 'php'
& php @Arguments
exit $LASTEXITCODE
