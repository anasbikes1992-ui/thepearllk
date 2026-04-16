$ErrorActionPreference = 'Stop'

Set-Location (Split-Path -Parent $PSScriptRoot)

$routePath = 'routes/api.php'
$matrixPath = 'API_ROUTE_MATRIX.md'

if (-not (Test-Path $routePath)) { Write-Error 'routes/api.php not found.' }
if (-not (Test-Path $matrixPath)) { Write-Error 'API_ROUTE_MATRIX.md not found.' }

$routeLines = Get-Content $routePath
$matrixContent = Get-Content $matrixPath -Raw

$codeRoutes = New-Object 'System.Collections.Generic.HashSet[string]'
$prefixStack = New-Object 'System.Collections.Generic.Stack[string]'

foreach ($line in $routeLines) {
  if ($line -match "Route::prefix\('(provider|admin)'\)") {
    $prefixStack.Push($Matches[1])
    continue
  }

  if ($prefixStack.Count -gt 0 -and $line -match "^\s*\}\);\s*$") {
    [void]$prefixStack.Pop()
    continue
  }

  if ($prefixStack.Count -eq 0) {
    continue
  }

  $currentPrefix = $prefixStack.Peek()
  $m = [regex]::Match($line, 'Route::(get|post|put|delete)\([''\"]([^''\"]*)[''\"]')
  if ($m.Success) {
    $method = $m.Groups[1].Value.ToUpper()
    $path = $m.Groups[2].Value.TrimStart('/')
    [void]$codeRoutes.Add("$method /api/v1/$currentPrefix/$path")
  }
}

if ($codeRoutes.Count -eq 0) {
  Write-Error 'No provider/admin routes were discovered in routes/api.php.'
}

$docRoutes = New-Object 'System.Collections.Generic.HashSet[string]'
$docMatches = [regex]::Matches($matrixContent, '`([A-Z]+\s+/api/v1/(provider|admin)/[^`]*)`')
foreach ($m in $docMatches) {
  [void]$docRoutes.Add($m.Groups[1].Value)
}

$missingInDoc = @()
foreach ($r in $codeRoutes) {
  if (-not $docRoutes.Contains($r)) { $missingInDoc += $r }
}

$extraInDoc = @()
foreach ($r in $docRoutes) {
  if (-not $codeRoutes.Contains($r)) { $extraInDoc += $r }
}

if ($missingInDoc.Count -gt 0 -or $extraInDoc.Count -gt 0) {
  $msg = @('Route matrix sync failed:')
  if ($missingInDoc.Count -gt 0) {
    $msg += 'Missing in API_ROUTE_MATRIX.md:'
    $msg += $missingInDoc
  }
  if ($extraInDoc.Count -gt 0) {
    $msg += 'Extra in API_ROUTE_MATRIX.md:'
    $msg += $extraInDoc
  }
  Write-Error ($msg -join "`n")
}

Write-Host 'Route matrix sync checks passed.'
