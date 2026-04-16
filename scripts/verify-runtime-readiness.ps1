$ErrorActionPreference = 'Continue'

Set-Location (Split-Path -Parent $PSScriptRoot)

$required = @(
  'artisan',
  'bootstrap/app.php',
  'phpunit.xml',
  'tests/TestCase.php'
)

$missing = @()
foreach ($file in $required) {
  if (-not (Test-Path $file)) {
    $missing += $file
  }
}

if ($missing.Count -eq 0) {
  Write-Host 'Runtime readiness: OK'
  exit 0
}

Write-Warning ('Runtime readiness incomplete. Missing: ' + ($missing -join ', '))
exit 0
