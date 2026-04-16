$ErrorActionPreference = 'Stop'

Set-Location (Split-Path -Parent $PSScriptRoot)

$checks = @(
  @{ policy = 'app/Policies/UserPolicy.php'; methods = @('viewAny','view','update','delete','suspend','unsuspend','ban','verifyEmail') },
  @{ policy = 'app/Policies/ListingPolicy.php'; methods = @('viewAny','view','create','update','delete','approve','reject','suspend','reactivate','viewStatistics') },
  @{ policy = 'app/Policies/BookingPolicy.php'; methods = @('viewAny','view','create','update','cancel','accept','reject','complete','resolveDispute') }
)

$failed = @()

foreach ($check in $checks) {
  if (-not (Test-Path $check.policy)) {
    $failed += "Missing policy file: $($check.policy)"
    continue
  }

  $content = Get-Content $check.policy -Raw

  foreach ($method in $check.methods) {
    if (-not [regex]::IsMatch($content, "function\s+$method\s*\(")) {
      $failed += "Missing policy method [$method] in $($check.policy)"
    }
  }
}

if ($failed.Count -gt 0) {
  Write-Error ("Controller-policy coverage failed:`n" + ($failed -join "`n"))
}

Write-Host 'Controller-policy coverage checks passed.'
