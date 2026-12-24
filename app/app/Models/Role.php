<?php

namespace App\Models;

use App\Forms\Attributes\DeleteConfirmation;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\JsonExtra\Attributes\ExtraField;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;

/**
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property string|null $icon
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read Collection<int, Permission> $permissions
 * @property-read Collection<int, User> $users
 */
#[DeleteConfirmation(titleKey: 'access.delete_role', descriptionKey: 'access.delete_confirm')]
#[Table('roles')]
#[Fillable(['name', 'guard_name', 'translations', 'extra'])]
#[Appends(['translated_name'])]
#[ExtraField('icon', cast: 'string')]
class Role extends Model
{
    use HasExtraData, HasShortflakeId, HasTranslations;

    protected $attributes = ['extra' => '{}', 'guard_name' => 'web'];

    /** @return BelongsToMany<Permission, $this> */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_has_permissions');
    }

    /** @return MorphToMany<User, $this> */
    public function users(): MorphToMany
    {
        return $this->morphedByMany(User::class, 'model', 'model_has_roles', 'role_id', 'model_id');
    }
}
