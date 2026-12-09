param([Parameter(ValueFromRemainingArguments=$true)][string[]]$Arguments)
. (Join-Path $PSScriptRoot 'php-runtime.ps1')
& $phpBinary @Arguments
exit $LASTEXITCODE
