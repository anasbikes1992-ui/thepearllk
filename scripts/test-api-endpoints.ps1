param(
  [string]$BaseUrl = 'http://127.0.0.1:8000',
  [string]$Login = $env:API_TEST_LOGIN,
  [string]$Password = $env:API_TEST_PASSWORD
)

$ErrorActionPreference = 'Stop'

function Test-Endpoint {
  param(
    [string]$Name,
    [string]$Method,
    [string]$Path,
    [int[]]$ExpectedStatus,
    [hashtable]$Headers = @{},
    [object]$Body = $null
  )

  $uri = "$BaseUrl$Path"

  try {
    $params = @{
      Uri = $uri
      Method = $Method
      Headers = $Headers
      UseBasicParsing = $true
    }

    if ($null -ne $Body) {
      $params['ContentType'] = 'application/json'
      $params['Body'] = ($Body | ConvertTo-Json -Depth 8)
    }

    $resp = Invoke-WebRequest @params
    $status = [int]$resp.StatusCode

    if ($ExpectedStatus -contains $status) {
      Write-Host "PASS [$status] $Name -> $Path"
      return @{ ok = $true; status = $status; body = $resp.Content }
    }

    Write-Host "FAIL [$status] $Name -> $Path (expected: $($ExpectedStatus -join ','))"
    return @{ ok = $false; status = $status; body = $resp.Content }
  }
  catch {
    $status = 0
    $content = ''

    if ($_.Exception.Response) {
      $status = [int]$_.Exception.Response.StatusCode
      try {
        $reader = New-Object System.IO.StreamReader($_.Exception.Response.GetResponseStream())
        $content = $reader.ReadToEnd()
      } catch {
        $content = $_.Exception.Message
      }
    } else {
      $content = $_.Exception.Message
    }

    if ($ExpectedStatus -contains $status) {
      Write-Host "PASS [$status] $Name -> $Path"
      return @{ ok = $true; status = $status; body = $content }
    }

    Write-Host "FAIL [$status] $Name -> $Path (expected: $($ExpectedStatus -join ','))"
    return @{ ok = $false; status = $status; body = $content }
  }
}

$results = @()

Write-Host "API endpoint smoke tests against $BaseUrl"

# Public endpoints
$results += Test-Endpoint -Name 'Public stays' -Method 'GET' -Path '/api/v1/stays' -ExpectedStatus @(200)
$results += Test-Endpoint -Name 'Public vehicles' -Method 'GET' -Path '/api/v1/vehicles' -ExpectedStatus @(200)
$results += Test-Endpoint -Name 'Public events' -Method 'GET' -Path '/api/v1/events' -ExpectedStatus @(200)
$results += Test-Endpoint -Name 'Public properties' -Method 'GET' -Path '/api/v1/properties' -ExpectedStatus @(200)
$results += Test-Endpoint -Name 'Public experiences' -Method 'GET' -Path '/api/v1/experiences' -ExpectedStatus @(200)
$results += Test-Endpoint -Name 'Public sme' -Method 'GET' -Path '/api/v1/sme' -ExpectedStatus @(200)

# Protected endpoints should reject guest
$results += Test-Endpoint -Name 'Guest me unauthorized' -Method 'GET' -Path '/api/v1/me' -ExpectedStatus @(401)
$results += Test-Endpoint -Name 'Guest provider unauthorized' -Method 'GET' -Path '/api/v1/provider/dashboard' -ExpectedStatus @(401)
$results += Test-Endpoint -Name 'Guest admin unauthorized' -Method 'GET' -Path '/api/v1/admin/analytics/overview' -ExpectedStatus @(401)

$token = $null
if ($Login -and $Password) {
  $loginResult = Test-Endpoint -Name 'Login' -Method 'POST' -Path '/api/v1/login' -ExpectedStatus @(200) -Body @{ login = $Login; password = $Password }
  $results += $loginResult

  if ($loginResult.ok) {
    try {
      $json = $loginResult.body | ConvertFrom-Json
      if ($json.token) {
        $token = [string]$json.token
      }
      elseif ($json.access_token) {
        $token = [string]$json.access_token
      }
    } catch {
      $token = $null
    }
  }

  if ($token) {
    $authHeaders = @{ Authorization = "Bearer $token"; Accept = 'application/json' }

    $results += Test-Endpoint -Name 'Auth me' -Method 'GET' -Path '/api/v1/me' -ExpectedStatus @(200) -Headers $authHeaders
    $results += Test-Endpoint -Name 'Auth provider dashboard access' -Method 'GET' -Path '/api/v1/provider/dashboard' -ExpectedStatus @(200,403) -Headers $authHeaders
    $results += Test-Endpoint -Name 'Auth admin analytics access' -Method 'GET' -Path '/api/v1/admin/analytics/overview' -ExpectedStatus @(200,403) -Headers $authHeaders
  }
  else {
    Write-Host 'WARN Login succeeded but no token field found in response.'
  }
}
else {
  Write-Host 'INFO Skipping authenticated endpoint tests. Set API_TEST_LOGIN and API_TEST_PASSWORD to enable.'
}

$failed = @($results | Where-Object { -not $_.ok })
Write-Host ''
Write-Host "Summary: $($results.Count - $failed.Count) passed, $($failed.Count) failed"

if ($failed.Count -gt 0) {
  exit 1
}

exit 0
