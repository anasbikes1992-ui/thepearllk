# API Documentation Entry

## Key Docs

1. `BACKEND_STATUS.md` - latest audit and compatibility fixes.
2. `STABILIZATION_TRACK.md` - backend stabilization plan and blockers.
3. `tests/README.md` - test harness status and execution steps.
4. `scripts/verify-backend.ps1` - snapshot-safe verification script.
5. `scripts/verify-rbac.ps1` - verifies provider/admin route guards.
6. `scripts/verify-runtime-readiness.ps1` - checks for missing Laravel runtime files.
7. `API_ROUTE_MATRIX.md` - enumerated provider/admin route surface.
8. `scripts/verify-policy-map.ps1` - validates policy mapping + guarded route groups.
9. `tests/Static/*` - phpunit static authorization checks.
10. `scripts/verify-controller-policy-coverage.ps1` - checks required methods exist in User/Listing/Booking policies.
11. `scripts/verify-route-matrix-sync.ps1` - verifies API_ROUTE_MATRIX.md matches provider/admin routes.
12. `scripts/verify-db-connectivity.ps1` - verifies DB host/port reachability from `.env`.
13. `scripts/test-api-endpoints.ps1` - HTTP smoke tests for public/protected/admin/provider routes.
14. `API_TEST_RUNBOOK.md` - end-to-end backend + endpoint test procedure.
15. `database/migrations/2026_04_11_000013_bootstrap_public_listing_tables_mysql.php` - minimal MySQL table bootstrap for public listing endpoint smoke checks.
16. `docs/swagger.yaml` - complete OpenAPI 3 Swagger specification for API v1.
17. `docs/SWAGGER.md` - usage guide for Swagger Editor and Swagger UI.
18. `docs/openapi/openapi.yaml` - split root OpenAPI spec.
19. `docs/openapi/domains/*.yaml` - domain-split specs (auth/marketplace/provider/admin).
20. `docs/openapi/examples.md` - beginner-friendly per-endpoint payload examples.
21. `scripts/build-openapi.ps1` - OpenAPI split/build pipeline and artifact generator.

## Current API Surface

1. Public `v1/*` browse and auth routes.
2. Authenticated `v1/provider/*` role-gated operations.
3. Authenticated `v1/admin/*` role-gated operations.
