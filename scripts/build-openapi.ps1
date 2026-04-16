$ErrorActionPreference = 'Stop'

Set-Location (Join-Path $PSScriptRoot '..')

$sourceSpec = 'docs/swagger.yaml'
$domainDir = 'docs/openapi/domains'
$rootSpec = 'docs/openapi/openapi.yaml'
$examplesMd = 'docs/openapi/examples.md'
$publicSpecYaml = 'public/docs/openapi.yaml'
$publicSpecJson = 'public/docs/openapi.json'
$publicFullYaml = 'public/docs/swagger-full.yaml'

if (-not (Test-Path $sourceSpec)) {
  throw "Missing source spec: $sourceSpec"
}

New-Item -ItemType Directory -Path $domainDir -Force | Out-Null
New-Item -ItemType Directory -Path 'public/docs' -Force | Out-Null

$domains = @{
  auth = @('/v1/register','/v1/login','/v1/logout','/v1/me','/v1/refresh-token')
  marketplace = @(
    '/v1/stays','/v1/stays/{id}','/v1/stays/{id}/book','/v1/my-stays-bookings',
    '/v1/vehicles','/v1/vehicles/{id}','/v1/vehicles/{id}/test-drive','/v1/vehicles/{id}/offer','/v1/my-vehicle-bookings',
    '/v1/taxi/request','/v1/taxi/rides/{id}','/v1/taxi/rides/{id}/cancel','/v1/taxi/rides/{id}/rate','/v1/my-taxi-rides',
    '/v1/events','/v1/events/{id}','/v1/events/{id}/buy-ticket','/v1/my-event-tickets',
    '/v1/properties','/v1/properties/{id}','/v1/properties/{id}/inquiry','/v1/my-property-inquiries',
    '/v1/experiences','/v1/experiences/{id}','/v1/experiences/{id}/book','/v1/my-experience-bookings',
    '/v1/social/feed','/v1/social/posts','/v1/social/posts/{id}/like','/v1/social/posts/{id}/comment','/v1/social/conversations','/v1/social/conversations/{id}/message',
    '/v1/sme','/v1/sme/{id}','/v1/sme/{id}/products','/v1/sme/{id}/contact',
    '/v1/reviews','/v1/my-reviews',
    '/v1/wallet','/v1/wallet/top-up','/v1/wallet/withdraw','/v1/wallet/transfer',
    '/v1/subscriptions','/v1/subscriptions/{id}/cancel','/v1/subscriptions/{id}/renew'
  )
  provider = @(
    '/v1/provider/listings','/v1/provider/listings/{id}','/v1/provider/listings/{id}/statistics',
    '/v1/provider/bookings','/v1/provider/bookings/calendar','/v1/provider/bookings/{id}','/v1/provider/bookings/{id}/accept','/v1/provider/bookings/{id}/reject','/v1/provider/bookings/{id}/complete',
    '/v1/provider/earnings','/v1/provider/earnings/transactions','/v1/provider/earnings/payouts','/v1/provider/earnings/request-payout','/v1/provider/earnings/analytics',
    '/v1/provider/dashboard','/v1/provider/dashboard/recent-bookings','/v1/provider/dashboard/recent-reviews','/v1/provider/dashboard/performance','/v1/provider/dashboard/charts/earnings',
    '/v1/provider/reviews','/v1/provider/reviews/statistics','/v1/provider/reviews/{id}','/v1/provider/reviews/{id}/respond'
  )
  admin = @(
    '/v1/admin/users','/v1/admin/users/{id}','/v1/admin/users/{id}/suspend','/v1/admin/users/{id}/unsuspend','/v1/admin/users/{id}/ban','/v1/admin/users/{id}/verify-email',
    '/v1/admin/listings','/v1/admin/listings/{id}','/v1/admin/listings/{id}/approve','/v1/admin/listings/{id}/reject','/v1/admin/listings/{id}/suspend','/v1/admin/listings/{id}/reactivate',
    '/v1/admin/bookings','/v1/admin/bookings/statistics','/v1/admin/bookings/{id}','/v1/admin/bookings/{id}/cancel','/v1/admin/bookings/{id}/resolve-dispute',
    '/v1/admin/reviews','/v1/admin/reviews/statistics','/v1/admin/reviews/{id}','/v1/admin/reviews/{id}/flag','/v1/admin/reviews/{id}/unflag',
    '/v1/admin/payouts','/v1/admin/payouts/statistics','/v1/admin/payouts/{id}','/v1/admin/payouts/{id}/approve','/v1/admin/payouts/{id}/reject','/v1/admin/payouts/{id}/process','/v1/admin/payouts/{id}/complete',
    '/v1/admin/analytics/overview','/v1/admin/analytics/revenue','/v1/admin/analytics/users','/v1/admin/analytics/bookings','/v1/admin/analytics/export',
    '/v1/admin/settings','/v1/admin/settings/{key}','/v1/admin/settings/reset'
  )
}

function Convert-PathToRefKey([string]$path) {
  return ($path -replace '/', '~1')
}

foreach ($name in $domains.Keys) {
  $filePath = Join-Path $domainDir ("$name.yaml")
  $lines = @('paths:')
  foreach ($p in $domains[$name]) {
    $key = Convert-PathToRefKey $p
    $lines += "  ${p}:"
    $lines += "    `$ref: '../../swagger.yaml#/paths/$key'"
  }
  Set-Content -Path $filePath -Value ($lines -join [Environment]::NewLine) -Encoding UTF8
}

$root = @(
  'openapi: 3.0.3',
  'info:',
  '  title: PearlHub API',
  '  version: 1.0.0',
  '  description: Domain-split API spec (auth, marketplace, provider, admin).',
  'servers:',
  '  - url: http://127.0.0.1:8000/api',
  '    description: Local development',
  'paths:'
)

foreach ($domainName in $domains.Keys) {
  foreach ($p in $domains[$domainName]) {
    $pathKey = Convert-PathToRefKey $p
    $root += "  ${p}:"
    $root += "    `$ref: './domains/${domainName}.yaml#/paths/$pathKey'"
  }
}

$root += 'components:'
$root += "  `$ref: '../swagger.yaml#/components'"
$root += 'security:'
$root += '  - bearerAuth: []'
Set-Content -Path $rootSpec -Value ($root -join [Environment]::NewLine) -Encoding UTF8

# Build per-endpoint examples markdown from route registry.
$jsonRoutes = php artisan route:list --path=v1 --json | ConvertFrom-Json
$apiRoutes = $jsonRoutes | Where-Object { $_.uri -like '*v1*' }

$exampleLines = @(
  '# API Endpoint Examples',
  '',
  'This file is generated by `scripts/build-openapi.ps1`.',
  'Each endpoint has a starter request/response example for beginner-friendly onboarding.',
  ''
)

foreach ($r in $apiRoutes) {
  $method = (($r.method -split '\|')[0]).ToUpper()
  $uri = '/' + $r.uri
  $auth = if (($r.middleware -join ',') -match 'auth:sanctum|Authenticate:sanctum') { 'Bearer token required' } else { 'Public endpoint' }

  $exampleLines += "## $method $uri"
  $exampleLines += ''
  $exampleLines += "- Auth: $auth"
  $exampleLines += ''
  $exampleLines += '```bash'
  if ($method -eq 'GET') {
    $exampleLines += ('curl -X {0} "http://127.0.0.1:8000{1}"' -f $method, $uri)
  } else {
    $exampleLines += ('curl -X {0} "http://127.0.0.1:8000{1}" -H "Content-Type: application/json" -d "{{}}"' -f $method, $uri)
  }
  $exampleLines += '```'
  $exampleLines += ''
  $exampleLines += '```json'
  $exampleLines += '{'
  $exampleLines += '  "success": true,'
  $exampleLines += '  "message": "Example response",'
  $exampleLines += '  "data": {}'
  $exampleLines += '}'
  $exampleLines += '```'
  $exampleLines += ''
}

$examplesText = ($exampleLines -join [Environment]::NewLine)
$examplesText = [regex]::Replace($examplesText, '(\r?\n){3,}', [Environment]::NewLine + [Environment]::NewLine)
$examplesText = $examplesText.TrimEnd() + [Environment]::NewLine
Set-Content -Path $examplesMd -Value $examplesText -Encoding UTF8

# Bundle split spec into a single JSON served by Laravel Swagger UI.
Copy-Item -Path $sourceSpec -Destination $publicFullYaml -Force
Copy-Item -Path $sourceSpec -Destination $publicSpecYaml -Force

# Optional JSON bundle (best effort). Skip if tooling or disk space blocks npm/npx.
try {
  npx --yes @redocly/cli@latest bundle $sourceSpec -o $publicSpecJson --ext json | Out-Null
  if ($LASTEXITCODE -eq 0 -and (Test-Path $publicSpecJson)) {
    Write-Host "- Bundled JSON spec: $publicSpecJson"
  } else {
    Write-Warning "JSON bundling skipped (npx exited with code $LASTEXITCODE). Using YAML bundle at $publicSpecYaml"
  }
}
catch {
  Write-Warning "JSON bundling skipped (tooling or disk constraints). Using YAML bundle at $publicSpecYaml"
}

Write-Host "OpenAPI build complete."
Write-Host "- Split domain refs generated in $domainDir"
Write-Host "- Beginner examples: $examplesMd"
Write-Host "- Bundled YAML spec: $publicSpecYaml"
