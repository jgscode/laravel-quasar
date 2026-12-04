<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laragear\WebAuthn\Contracts\WebAuthnAuthenticatable;
use Laragear\WebAuthn\WebAuthnAuthentication;

#[Fillable(['name', 'email', 'password', 'settings'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements WebAuthnAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, WebAuthnAuthentication;

    /** @var array<int, string>|null Memoised by permissionNames(). */
    protected ?array $permissionNameCache = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function savedFilters(): HasMany
    {
        return $this->hasMany(SavedFilter::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * Names of the permissions granted through the user's roles. Admins are not special-cased
     * here: this is what the roles give, `hasPermission()` is what the user may do.
     *
     * @return array<int, string>
     */
    public function permissionNames(): array
    {
        return $this->permissionNameCache ??= Permission::query()
            ->whereIn('id', DB::table('permission_role')
                ->join('role_user', 'role_user.role_id', '=', 'permission_role.role_id')
                ->where('role_user.user_id', $this->getKey())
                ->select('permission_role.permission_id'))
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    /** Admins skip RBAC entirely. */
    public function hasPermission(string $name): bool
    {
        return $this->is_admin || in_array($name, $this->permissionNames(), true);
    }

    /** Call after changing the user's roles (or their permissions) within the same request. */
    public function forgetPermissionCache(): void
    {
        $this->permissionNameCache = null;
    }

    /** Serialised as `permissions` once `append('permissions')` is called on the instance. */
    protected function permissions(): Attribute
    {
        return Attribute::get(fn () => $this->permissionNames());
    }
}
