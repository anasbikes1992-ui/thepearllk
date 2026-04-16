$ErrorActionPreference = 'Stop'

Set-Location (Split-Path -Parent $PSScriptRoot)

$routeFile = 'routes/api.php'
if (-not (Test-Path $routeFile)) {
  Write-Error 'routes/api.php is missing.'
}

$content = Get-Content $routeFile -Raw

$checks = @(
  "Route::prefix('provider')->middleware('can:provider-access')->group(function ()",
  "Route::prefix('admin')->middleware('can:admin-access')->group(function ()",
  "Route::post('/users/{id}/ban', [AdminUsersController::class, 'ban']);",
  "Route::post('/bookings/{id}/accept', [ProviderBookingController::class, 'accept']);",
  "Route::get('/analytics/overview', [AdminAnalyticsController::class, 'overview']);"
)

$failed = @()
foreach ($needle in $checks) {
  if (-not $content.Contains($needle)) {
    $failed += $needle
  }
}

if ($failed.Count -gt 0) {
  Write-Error ("RBAC route checks failed:\n" + ($failed -join "\n"))
}

Write-Host 'RBAC route checks passed.'
