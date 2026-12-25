# Laravel + Quasar

A **full-stack application in a single repository**: a Laravel 13 backend and a Quasar (Vue 3 + TypeScript) single-page app, built around **user management and role-based permissions**. It is meant as a solid starting point for back-office applications: authentication, account security, a searchable users table and a permissions system driven by the application's own routes.

The UI is in Brazilian Portuguese.

## Stack

This is one project, not two: Laravel serves the Quasar SPA itself. A catch-all route renders a single Blade view (`resources/views/app.blade.php`) that loads the Vite bundle, and the API lives under `/api` on the same origin. Because of that there is a single deployment, a single session cookie with CSRF protection (no tokens, no CORS) and one test and build workflow. The SPA sources are in `resources/ts` and Vite compiles them into `public/build`.

- **Backend:** PHP 8.4.1+, Laravel 13, session-based authentication (same-domain cookie + CSRF), WebAuthn via `laragear/webauthn`
- **Frontend:** Vue 3, Quasar 2, TypeScript, Vue Router, Vite
- **Database:** SQLite by default (sessions, cache and queue also use the database)
- **Tests:** PHPUnit (feature tests with `RefreshDatabase`)

## Features

### Authentication

- Session login with "remember me" and throttling.
- **Passkeys (WebAuthn):** sign in without a password; users register and remove passkeys from their account page.
- **Forgot password:** emailed reset link (single-use, expires in 60 minutes). The request endpoint never reveals whether an e-mail has an account. Resetting the password ends every session of the user, and so does an admin setting a new one for them.

### Account

- Edit profile, change e-mail and change password, choosing whether to sign out the other devices.
- **Active sessions:** list every device signed in, revoke one or all the others. Either way, "remember me" stops working on every other device.
- Delete own account (also drops its sessions).
- When the session expires or is revoked, the next request sends the user back to the login page with a notice.
- Per-user appearance settings: five themes plus automatic, font family, font size, text case and reduced effects (no blur or animations, for slower computers).

### User management

- Users table with virtual scrolling, server-side sorting and an offset/limit window API.
- Quick search over id, name and e-mail (`??` wildcard support).
- **Advanced filter:** nested AND/OR groups with 16 operators (equals, contains, starts/ends with, in, between, is null, ...). Fields are whitelisted by the backend and the tree is size-limited.
- **Saved filters** per user, and per-user visible-column selection.
- Create, edit and delete users, assigning roles in the same dialog.

### Roles and permissions (RBAC)

- **Permissions come from routes.** Every route behind the `rbac` middleware is one permission, named after the route (for example `users.index`). Nobody creates permissions by hand.
- `php artisan permissions:sync` (or `./sync-permissions.sh`) keeps the `permissions` table equal to the routes: it creates new ones, refreshes labels and removes the ones whose route is gone. Labels live in `lang/pt-BR/permissions.php`.
- **Roles editor** (admins only): a role is a name, a description and the permissions ticked for it. Users can hold several roles.
- Administrators (`is_admin`) bypass every permission check. A protected route without a name is denied, never left open.
- Non-admins can only hand out roles they hold themselves, and cannot touch admins or users with permissions they lack (`UserPolicy`).
- The signed-in user's permissions are sent to the SPA, which hides menu items and guards routes accordingly (the API enforces them regardless).
- **Guineapig:** a throwaway CRUD resource used to exercise RBAC. It is registered only in the `local` and `testing` environments (`routes/sandbox.php`, `database/migrations/sandbox`), so it never exists in production.

## Requirements

- PHP 8.4.1+ with the SQLite extension, and Composer
- Node.js 22.12+ and npm
- Optional: [Mailpit](https://mailpit.axllent.org) to read the e-mails sent in development

## Getting started

```bash
composer setup                 # install deps, create .env, app key, migrate, build assets
php artisan db:seed            # 100 users, including admin@localhost
php artisan permissions:sync   # create the permissions from the routes
composer dev                   # php artisan serve + queue + vite
```

The seeded administrator is `admin@localhost`; all seeded users share the factory default password (`password`). For that reason the seeder refuses to run outside the `local` and `testing` environments.

On a real environment, skip the seeder and create the first administrator with:

```bash
php artisan admin:create       # asks for name, e-mail and password
```

Set `APP_NAME` in `.env`: it is the name shown in the interface and in the e-mails. Set `APP_URL` to the address people open, port included: the password reset link is built from it.

To receive e-mails locally, run Mailpit and keep the defaults of `.env.example` (SMTP on `127.0.0.1:1025`); the inbox is at http://localhost:8025.

## AI tooling (Laravel Boost)

[Laravel Boost](https://laravel.com/docs/boost) is installed as a dev dependency and configured for **Claude Code**: guidelines in `CLAUDE.md`, skills in `.claude/skills` and the MCP server in `.mcp.json`. The selection is stored in `boost.json`.

To use another agent (Cursor, Codex, Copilot, ...), run the installer and pick it in the prompt:

```bash
php artisan boost:install
```

## Testing

```bash
composer test
```

The frontend is type-checked and built with `npm run build`.

## Adding a protected resource

1. Register its routes with the `auth` and `rbac` middleware, giving them names (`Route::apiResource('things', ...)` names them `things.index`, `things.store`, ...).
2. Add the labels to `lang/pt-BR/permissions.php`.
3. Run `php artisan permissions:sync` (also on every deploy) and tick the new permissions in the roles editor.

## Project layout

| Path | Purpose |
|---|---|
| `app/Http/Controllers` | API controllers (auth, account, passkeys, users, roles, permissions) |
| `app/Http/Middleware/EnsureHasPermission.php` | the `rbac` middleware |
| `app/Services` | `AdvancedFilter` and `LikeSearch`, reusable by any listing |
| `app/Console/Commands` | `permissions:sync` and `admin:create` |
| `lang/pt-BR` | validation messages, field names and permission labels |
| `resources/ts` | Quasar SPA: pages, components, router, auth store, themes |
| `routes/web.php` | API (`/api/*`) and the SPA catch-all |
| `tests/Feature` | feature tests for auth, accounts, users, roles and RBAC |

## License

MIT
