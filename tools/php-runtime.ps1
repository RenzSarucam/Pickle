# Shared runtime selection for PHP, Composer, and their child PHP processes.
$projectRoot = Split-Path $PSScriptRoot -Parent
$runtimeConfig = Join-Path $projectRoot '.runtime/php-runtime.json'
$phpBinary = if (Test-Path -LiteralPath $runtimeConfig) {
    (Get-Content -Raw -LiteralPath $runtimeConfig | ConvertFrom-Json).binary
} else {
    (Get-Command php -ErrorAction Stop).Source
}
if (!$phpBinary -or !(Test-Path -LiteralPath $phpBinary -PathType Leaf)) {
    throw 'Configured PHP executable was not found. Check .runtime/php-runtime.json or PATH.'
}
$env:PATH = (Split-Path $phpBinary -Parent) + [IO.Path]::PathSeparator + $env:PATH
$env:PHP_INI_SCAN_DIR = Join-Path $PSScriptRoot 'php'
