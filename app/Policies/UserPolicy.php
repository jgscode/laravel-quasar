<?php

namespace App\Policies;

use App\Models\User;

/**
 * Who may edit or delete whom. Without this, anyone with `users.update` could take over a
 * more privileged account by changing its e-mail or password.
 */
class UserPolicy
{
    public function update(User $actor, User $target): bool
    {
        return $this->manages($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $this->manages($actor, $target);
    }

    /** Admins manage everyone; others never admins, and only users who have nothing they lack. */
    private function manages(User $actor, User $target): bool
    {
        if ($actor->is_admin) {
            return true;
        }

        if ($target->is_admin) {
            return false;
        }

        return array_diff($target->permissionNames(), $actor->permissionNames()) === [];
    }
}
