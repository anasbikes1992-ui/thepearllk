$ErrorActionPreference = 'Stop'

Set-Location (Split-Path -Parent $PSScriptRoot)

$providerPath = 'app/Providers/AuthServiceProvider.php'
$routePath = 'routes/api.php'

if (-not (Test-Path $providerPath)) {
  Write-Error 'AuthServiceProvider file is missing.'
}

if (-not (Test-Path $routePath)) {
  Write-Error 'Route file is missing.'
}

$provider = Get-Content $providerPath -Raw
$route = Get-Content $routePath -Raw

$policyChecks = @(
  '\\App\\Models\\User::class\s*=>\s*\\App\\Policies\\UserPolicy::class',
  '\\App\\Models\\Listing::class\s*=>\s*\\App\\Policies\\ListingPolicy::class',
  '\\App\\Models\\Booking::class\s*=>\s*\\App\\Policies\\BookingPolicy::class'
)

$routeChecks = @(
  "Route::prefix('provider')->middleware('can:provider-access')->group(function ()",
  "Route::prefix('admin')->middleware('can:admin-access')->group(function ()"
)

$failed = @()

foreach ($check in $policyChecks) {
  if (-not [regex]::IsMatch($provider, $check)) {
    $failed += "Missing policy map: $check"
  }
}

foreach ($check in $routeChecks) {
  if (-not $route.Contains($check)) {
    $failed += "Missing route guard: $check"
  }
}

if ($failed.Count -gt 0) {
  Write-Error ("Policy map verification failed:`n" + ($failed -join "`n"))
}

Write-Host 'Policy map verification passed.'
