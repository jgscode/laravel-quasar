<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Signs a user's devices out, never the one making the request. */
class SessionRevoker
{
    /** Ends every session of the user, except the current one if it is theirs. */
    public static function revokeAll(User $user): void
    {
        self::forgetRememberedDevices($user);
        self::revocableSessions($user)->delete();
    }

    /** Ends one session. The current one is ignored: use logout for that. */
    public static function revoke(User $user, string $id): void
    {
        self::forgetRememberedDevices($user);
        self::revocableSessions($user)->where('id', $id)->delete();
    }

    /**
     * Without this, a device whose session was deleted signs itself back in through its
     * "remember me" cookie. Laravel keeps a single remember token per user, so every device is
     * forgotten; the current one gets a new cookie if it had one. That login changes the
     * session id, so call this before reading the current id.
     */
    public static function forgetRememberedDevices(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();

        $guard = Auth::guard('web');

        if ($user->is($guard->user()) && request()->hasCookie($guard->getRecallerName())) {
            $guard->login($user, remember: true);
        }
    }

    private static function revocableSessions(User $user): Builder
    {
        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when(
                $user->is(Auth::guard('web')->user()),
                fn (Builder $query) => $query->where('id', '!=', session()->getId()),
            );
    }
}
