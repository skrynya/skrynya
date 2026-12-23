<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;

/**
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read Collection<int, Role> $roles
 */
#[Table('permissions')]
#[Fillable(['name', 'guard_name', 'translations', 'extra'])]
#[Appends(['translated_name'])]
class Permission extends Model
{
    use HasExtraData, HasShortflakeId, HasTranslations;

    protected $attributes = ['extra' => '{}', 'guard_name' => 'web'];

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_has_permissions');
    }
}
