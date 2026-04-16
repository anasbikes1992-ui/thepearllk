# Swagger Documentation

## Files

- Main OpenAPI spec: `docs/swagger.yaml`
- Split root spec: `docs/openapi/openapi.yaml`
- Domain specs: `docs/openapi/domains/*.yaml`
- Beginner examples: `docs/openapi/examples.md`
- Bundled runtime spec (always generated): `public/docs/openapi.yaml`
- Bundled JSON spec (best effort): `public/docs/openapi.json`
- In-app Swagger UI page: `/docs/swagger`

## What's Covered

- All routes from `routes/api.php`
- Public endpoints
- Authenticated endpoints (`auth:sanctum`)
- Provider endpoints (`can:provider-access`)
- Admin endpoints (`can:admin-access`)
- Request body schemas and key query/path parameters
- Standard response statuses (`200`, `201`, `400`, `401`, `403`, `404`, `422`)

## Open in Swagger Editor

1. Open <https://editor.swagger.io/>
2. Copy content of `docs/swagger.yaml`
3. Paste into the left pane

## Build Split Specs + Bundle

From `api`:

```powershell
npm install
npm run openapi:build
```

This generates:

- `docs/openapi/domains/*.yaml` (auth / marketplace / provider / admin)
- `docs/openapi/examples.md` (per-endpoint request/response starter payloads)
- `public/docs/openapi.yaml` (single bundled spec served by Laravel)
- `public/docs/openapi.json` (generated if Redocly tooling can run)

## Use Swagger UI Inside Laravel

Run API:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Open:

- <http://127.0.0.1:8000/docs/swagger>

## Run Swagger UI Locally with Docker

```powershell
docker run --rm -p 8080:8080 -e SWAGGER_JSON=/foo/swagger.yaml -v ${PWD}/docs:/foo swaggerapi/swagger-ui
```

Then open:

- <http://localhost:8080>

## Auth in Swagger UI

Use `Authorize` and set:

- Type: Bearer token
- Header: `Authorization: Bearer <token>`

Get a token via:

- `POST /api/v1/login`

## Notes

- Base server in spec points to local `http://127.0.0.1:8000/api`.
- If your runtime URL differs, change the `servers` section in `docs/swagger.yaml`.
- Re-run `npm run openapi:build` whenever routes or request validation rules change.

## Beginner-Friendly Workflow (Recommended)

1. Start with Auth first:
   - Try `POST /v1/register`, `POST /v1/login`, then click `Authorize` in Swagger UI.
2. Use one vertical at a time:
   - Follow `GET list` -> `GET detail` -> `POST action` (book/inquiry/etc).
3. Learn HTTP status meanings early:
   - `200/201` success, `401` not logged in, `403` role not allowed, `422` validation issues.
4. Keep examples close to code:
   - Use `docs/openapi/examples.md` as the first payload reference before writing frontend forms.
5. Validate docs in CI eventually:
   - Add a pipeline step to run `scripts/build-openapi.ps1` and fail if route count and documented operation count drift.
6. For new endpoint development:
   - Add route + validation in controller + smoke test + update docs in the same PR.
