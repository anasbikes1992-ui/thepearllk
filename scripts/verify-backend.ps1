$ErrorActionPreference = 'Stop'

Write-Host 'PearlHub API verification (snapshot-safe)'

$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$requiredFiles = @(
  'composer.json',
  'routes/api.php',
  'app/Providers/AuthServiceProvider.php',
  'app/Http/Controllers/Api/v1/AuthController.php',
  'app/Models/User.php',
  'app/Models/Listing.php',
  'app/Models/Booking.php',
  'database/migrations/2026_04_10_000012_create_marketplace_compat_tables.php'
)

$missing = @()
foreach ($f in $requiredFiles) {
  if (-not (Test-Path $f)) { $missing += $f }
}

if ($missing.Count -gt 0) {
  Write-Error ('Missing required files: ' + ($missing -join ', '))
}

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
  Write-Error 'PHP binary is not available in PATH.'
}

$lintTargets = @(
  'app/Http/Controllers/Api/v1/AuthController.php',
  'app/Providers/AuthServiceProvider.php',
  'app/Models/User.php',
  'app/Models/Listing.php',
  'app/Models/Booking.php',
  'routes/api.php',
  'database/migrations/2026_04_10_000012_create_marketplace_compat_tables.php'
)

foreach ($target in $lintTargets) {
  php -l $target | Write-Host
}

if (-not (Test-Path 'artisan')) {
  Write-Warning 'artisan is missing in this snapshot. Full Laravel runtime checks are skipped.'
  exit 0
}

Write-Host 'artisan found. Run full checks manually:'
Write-Host '  php artisan migrate --pretend'
Write-Host '  php artisan test'
