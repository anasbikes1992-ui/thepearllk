# Backend Status Audit (April 10, 2026)

## What Was Verified

1. API controller and test file presence for Provider/Admin domains.
2. Route registration coverage in `routes/api.php`.
3. Auth/role consistency across `User`, `AuthController`, `AuthServiceProvider`, and Policies.
4. Runtime tooling availability (`artisan`, PHPUnit) in this workspace.

## High-Risk Findings

1. **Framework bootstrap is incomplete in current folder**
   - `api/artisan` is missing.
   - `vendor/bin/phpunit` is missing.
   - Impact: cannot run Laravel route list, migrations, or tests from this folder.

2. **Domain model schema mismatch still exists**
   - Controllers/factories reference models/tables such as `Listing`, `Booking`, `Setting`, `Vertical`.
   - Current migrations in this workspace define vertical-specific entities (`stays_*`, `vehicle_*`, etc.) and do not show generic `listings` / `bookings` / `settings` / `verticals` tables.
   - Impact: API endpoints may fail at runtime until model/table alignment is finished.

3. **Test suite currently cannot be executed in this workspace state**
   - Due to missing framework entrypoint + missing dependencies.

## Fixes Applied In This Session

1. **Auth role mapping fixed**
   - Updated `AuthController` to use `role` and `language` fields.
   - Mapped `name` input into `first_name` and `last_name` for current user schema.

2. **Authorization gates corrected**
   - Updated `AuthServiceProvider` gates from `user_type`/`hasRole` to role-based checks.

3. **User model compatibility helpers added**
   - Added `isAdmin()`, `isProvider()`, `isCustomer()`.
   - Added computed `name` accessor/mutator compatibility.
   - Added compatibility relationships used by controller code: `listings()`, `bookings()`, `reviews()`, `payouts()`.

4. **Provider/Admin route groups registered**
   - Added route mappings for implemented Provider/Admin controllers under `v1/provider` and `v1/admin`.

5. **Compatibility model layer added**
   - Added missing models used by controller/factory code: `Listing`, `Booking`, `Vertical`, `Setting`, `Media`, `Availability`.
   - Added `Setting` alias binding to `admin_settings` table.

6. **Compatibility migration added**
   - Added `2026_04_10_000012_create_marketplace_compat_tables.php` to create missing marketplace tables when absent:
     - `verticals`, `listings`, `bookings`, `media`, `availabilities`, `listing_amenities`, `admin_settings`.

## Current Completion Summary

- Frontend implementation: **complete** (from prior session history)
- Provider + Admin controller/test scaffolding: **present**
- Policy files: **present and lint-clean**
- Documentation in API folder: **started** with this status audit

## Remaining Backend Work To Reach Production-Ready

1. **Align data model with controllers and factories**
   - Option A: introduce generic marketplace tables/models (`listings`, `bookings`, `settings`, `verticals`, etc.).
   - Option B: refactor controllers/factories/tests to vertical-specific models already in migrations.

2. **Restore executable Laravel app surface in `api/`**
   - Add/restore `artisan`, app bootstrap files, and install dependencies.

3. **Run full verification once bootstrap is restored**
   - `php artisan migrate:fresh --seed`
   - `php artisan test`
   - endpoint smoke tests for provider/admin routes

4. **Tighten authorization middleware at route level**
   - Add explicit role middleware for `v1/provider/*` and `v1/admin/*` groups.

## Recommendation

Current implementation now follows **Option A (compatibility)** by introducing canonical marketplace compatibility models and migration tables required by Provider/Admin modules. Next step is to either:

1. Keep Option A and fully harden these tables/routes/tests in CI, or
2. Migrate to Option B in a dedicated refactor if the product should stay strictly vertical-specific.
