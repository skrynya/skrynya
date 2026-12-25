<?php

namespace App\Models;

use App\Authorization\EffectivePermissions;
use App\Authorization\PermissionSet;
use App\Forms\Attributes\DeleteConfirmation;
use App\Models\General\Notification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Organizations\Concerns\HasOrganizations;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Role> $roles
 * @property-read Collection<int, Permission> $globalPermissions
 * @property-read Collection<int, Notification> $inventoryNotifications
 */
#[DeleteConfirmation(
    titleKey: 'profile.delete_confirm_title',
    descriptionKey: 'profile.delete_confirm_description',
    confirmLabelKey: 'profile.delete_confirm_button',
    cancelLabelKey: 'profile.cancel',
    passwordLabelKey: 'profile.password',
)]
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasApiTokens<PersonalAccessToken> */
    use HasApiTokens;

    use HasExtraData, HasOrganizations, HasShortflakeId, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $attributes = ['extra' => '{}'];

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
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /** @return MorphToMany<Role, $this> */
    public function roles(): MorphToMany
    {
        return $this->morphToMany(Role::class, 'model', 'model_has_roles', 'model_id', 'role_id');
    }

    /** @return MorphToMany<Permission, $this> */
    public function globalPermissions(): MorphToMany
    {
        return $this->morphToMany(Permission::class, 'model', 'model_has_permissions', 'model_id', 'permission_id');
    }

    public function globalPermissionSet(string $guard = 'web'): PermissionSet
    {
        return new PermissionSet(app(EffectivePermissions::class)->global($this, $guard));
    }

    public function organizationPermissionSet(Organization $organization, string $guard = 'web'): PermissionSet
    {
        return new PermissionSet(app(EffectivePermissions::class)->organization($this, $organization, $guard));
    }

    public function hasGlobalPermission(string $permission, string $guard = 'web'): bool
    {
        if ($this->globalPermissions()->where('permissions.name', $permission)->where('permissions.guard_name', $guard)->exists()) {
            return true;
        }

        return $this->roles()->where('roles.guard_name', $guard)->whereHas('permissions', fn (Builder $query) => $query->where('permissions.name', $permission)->where('permissions.guard_name', $guard))->exists();
    }

    /** @return HasMany<Notification, $this> */
    public function inventoryNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }
}
