#!/usr/bin/env bash
#
# Sync the RBAC permissions with the application's routes.
#
#   ./sync-permissions.sh
#
# Permissions are NOT edited by hand or through the API: each route behind the `rbac`
# middleware is one permission, and this command keeps the `permissions` table equal to
# them (it creates new ones, refreshes labels and deletes those of routes that are gone,
# which also takes them away from every role). Labels live in lang/pt-BR/permissions.php.
#
# Run it:
#   - after `php artisan migrate` on a new environment;
#   - every time a protected route is added, renamed or removed;
#   - on every deploy.
#
# Without it the roles editor has nothing to offer (or offers stale permissions), and a new
# route is only reachable by admins until someone syncs.

set -euo pipefail

cd "$(dirname "$0")"

php artisan permissions:sync "$@"
