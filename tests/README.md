# API Tests Status

Runtime harness has been restored and static API tests are now runnable.

## Current test sequence

1. `composer install --ignore-platform-reqs`
2. `php artisan key:generate --force`
3. `php artisan optimize:clear`
4. `php artisan migrate --pretend --force`
5. `php artisan migrate --force`
6. `php artisan test tests/Static`
7. `php artisan test tests/Feature`

## Priority feature groups

1. `tests/Feature/Provider/*`
2. `tests/Feature/Admin/*`

## Endpoint smoke

- Run `scripts/test-api-endpoints.ps1` for HTTP-level route checks against a running server.
