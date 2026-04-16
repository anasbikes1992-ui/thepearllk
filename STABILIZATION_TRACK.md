# Backend Stabilization Track

## Scope Completed

1. Role/auth consistency aligned across auth controller, user model, and gates.
2. Provider/Admin routes registered and role-gated.
3. Compatibility models added for missing marketplace entities.
4. Compatibility migration added for missing marketplace tables.
5. Snapshot-safe verification script added: `scripts/verify-backend.ps1`.
6. RBAC route guard script added: `scripts/verify-rbac.ps1`.
7. Runtime readiness checker added: `scripts/verify-runtime-readiness.ps1`.
8. Policy map verifier added: `scripts/verify-policy-map.ps1`.
9. Static authorization checks added:
	- `tests/Static/PolicyRegistrationStaticTest.php`
	- `tests/Static/RouteGuardStaticTest.php`
10. Controller-policy coverage verifier added: `scripts/verify-controller-policy-coverage.ps1`.
11. Route-matrix sync verifier added: `scripts/verify-route-matrix-sync.ps1`.
12. Route-matrix parser hardened for nested provider/admin groups (stack-based prefix tracking).
13. All static backend guardrail scripts currently passing in this snapshot.
14. DB reachability helper added: `scripts/verify-db-connectivity.ps1`.

## Open Risks

1. This workspace snapshot has no `artisan`, no `bootstrap/app.php`, and no phpunit config.
2. End-to-end verification is blocked until full Laravel runtime files are restored.
3. Host-side migration/feature tests require PostgreSQL reachable at the configured local DB host.

## Next Backend Stabilization Steps

1. Run `scripts/verify-rbac.ps1`, `scripts/verify-policy-map.ps1`, and `scripts/verify-controller-policy-coverage.ps1` on every auth/routing change.
2. Run `scripts/verify-route-matrix-sync.ps1` when route docs are edited.
3. Restore missing Laravel bootstrap files (track with `scripts/verify-runtime-readiness.ps1`).
4. Run migration dry run and real migration in dev DB.
5. Execute provider/admin feature tests.
6. Execute static authorization tests under `tests/Static` when phpunit config is restored.
