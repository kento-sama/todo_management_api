# Todo Management API

Laravel 12 API for the Todo Management Flutter client. It uses Sanctum,
Spatie Laravel Permission, UUID primary keys, SQLite by default, and
permission middleware on every protected resource and relationship endpoint.
Features are isolated with nwidart/laravel-modules, and model/relationship
changes are recorded with Spatie Laravel Activitylog.

## Setup

Requirements: PHP 8.2+, Composer, and a PHP PDO driver for the selected
database (SQLite or MySQL).

```sh
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

The seeded administrator is configured through `ADMIN_EMAIL`, `ADMIN_NAME`,
and `ADMIN_PASSWORD`. Change the example password before sharing or deploying
the API.

The project is configured for Laragon at `http://todo_management_api.com`.
The Flutter `.env` should use:

```dotenv
API_BASE_URL=http://todo_management_api.com/api
```

Ensure that hostname is reachable from the device running Flutter. For an
Android emulator, that may require a different host mapping or an emulator
network route to the Laragon development machine.

## Authentication

- `POST /api/auth/register`
- `POST /api/auth/login`
- `POST /api/auth/refresh`
- `GET /api/auth/me`
- `POST /api/auth/logout`

Login and registration return a 15-minute Sanctum access token and a rotating
30-day opaque refresh token. Only a SHA-256 refresh-token digest is stored.
Refresh requests rotate both tokens, and old refresh tokens are single-use.

## Authorization

Resource CRUD routes require the corresponding `todos`, `users`, `roles`, or
`permissions` action permission. Relationship routes require:

- `roles.assign_permissions`
- `users.assign_roles`
- `users.assign_permissions`

The `DatabaseSeeder` creates all required permissions and grants them to the
`administrator` role.

## Modules and activity logs

The API is split into `Modules/Auth`, `Modules/Todos`, `Modules/Users`,
`Modules/Roles`, and `Modules/Permissions`. API routes are registered by each
enabled module; `modules_statuses.json` controls module enablement.

Model changes for users, todos, roles, and permissions and explicit
authentication/access-management actions are stored in the `activity_log`
table. The audit records preserve UUID subject/causer identifiers, event names,
properties, and model changes.

## Relationship routes

All of these accept an array of names in the JSON body:

- `POST/DELETE /api/roles/{role}/permissions`
- `POST/DELETE /api/users/{user}/roles`
- `POST/DELETE /api/users/{user}/permissions`

`POST` grants or assigns names; `DELETE` revokes or unassigns them. Role and
permission creation is independent from relationship management so the
assignment-specific permissions cannot be bypassed through general updates.

## Tests

```sh
php artisan test
```

Tests cover token rotation, logout revocation, UUID IDs, incremental
relationship operations, and authorization failures.
