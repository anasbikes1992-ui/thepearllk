# API Test Runbook

This runbook gives a repeatable way to run backend and endpoint checks for customer/provider/admin API surfaces.

## 1) Prerequisites

- PHP 8.3+ and Composer installed
- MySQL or PostgreSQL running and reachable from `api/.env`
- `api/.env` present with valid DB credentials

## 2) Backend bootstrap

From [api](api):

```powershell
composer install --ignore-platform-reqs
php artisan key:generate --force
php artisan optimize:clear
```

## 3) Core verification checks

From [api](api):

```powershell
./scripts/verify-runtime-readiness.ps1
./scripts/verify-backend.ps1
./scripts/verify-rbac.ps1
./scripts/verify-policy-map.ps1
./scripts/verify-controller-policy-coverage.ps1
./scripts/verify-route-matrix-sync.ps1
./scripts/verify-db-connectivity.ps1
```

Expected result:
- all scripts pass
- DB connectivity reports OK

## 4) Migration and test checks

From [api](api):

```powershell
php artisan migrate --pretend --force
php artisan migrate --force
php artisan test tests/Static
php artisan test tests/Feature
```

Expected result:
- migrations run without parser/SQL errors
- static and feature suites pass

## 5) Run API server

From [api](api):

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

## 6) Endpoint smoke tests (public + auth + admin/provider)

Option A, guest/public only:

```powershell
./scripts/test-api-endpoints.ps1
```

Option B, include authenticated checks:

```powershell
$env:API_TEST_LOGIN = 'admin@example.com'
$env:API_TEST_PASSWORD = 'your-password'
./scripts/test-api-endpoints.ps1
```

The script validates:
- public listing endpoints return `200`
- protected endpoints return `401` for guests
- authenticated admin/provider endpoints return `200` or `403` depending on role

## 7) Admin dashboard web flow

Backend in terminal 1:

```powershell
cd d:\MY Pearl\api
php artisan serve --host=127.0.0.1 --port=8000
```

Web in terminal 2:

```powershell
cd d:\MY Pearl\web
npm install
$env:NEXT_PUBLIC_API_URL='http://127.0.0.1:8000'
npm run dev
```

Open:
- `http://localhost:3000/en/login`
- `http://localhost:3000/en/admin`
- `http://localhost:3000/en/dashboard`

## 8) Known environment caveat

If full migrations fail with PostgreSQL-specific SQL while using MySQL, you have two paths:

1. Use PostgreSQL for full platform parity (recommended for production-like testing).
2. For local API smoke validation, apply the bootstrap compatibility migration first:

```powershell
php artisan migrate --path=database/migrations/2026_04_11_000013_bootstrap_public_listing_tables_mysql.php --force
```

Then re-run:

```powershell
./scripts/test-api-endpoints.ps1
```
