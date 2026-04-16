$ErrorActionPreference = 'Stop'

Set-Location (Split-Path -Parent $PSScriptRoot)

$envFile = '.env'
if (-not (Test-Path $envFile)) {
  Write-Error '.env not found.'
}

$envMap = @{}
foreach ($line in Get-Content $envFile) {
  if ($line -match '^\s*#' -or $line -notmatch '=') {
    continue
  }

  $parts = $line -split '=', 2
  $key = $parts[0].Trim()
  $value = $parts[1].Trim().Trim('"')
  $envMap[$key] = $value
}

$dbHost = if ($envMap.ContainsKey('DB_HOST')) { $envMap['DB_HOST'] } else { '127.0.0.1' }
$port = if ($envMap.ContainsKey('DB_PORT')) { [int]$envMap['DB_PORT'] } else { 5432 }

$result = Test-NetConnection -ComputerName $dbHost -Port $port -WarningAction SilentlyContinue
if (-not $result.TcpTestSucceeded) {
  Write-Warning "Database connectivity failed for ${dbHost}:${port}."
  Write-Host 'Expected next action:'
  Write-Host '  - start PostgreSQL locally or via docker compose'
  Write-Host '  - rerun: php artisan migrate --pretend --force'
  exit 0
}

Write-Host "Database connectivity: OK (${dbHost}:${port})"
