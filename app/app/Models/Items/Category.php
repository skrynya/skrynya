<?php

namespace App\Models\Items;

use App\Models\Pivots\InventoryPivot;
use App\Onboarding\ItemCatalogStep;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Onboarding\Attributes\OnboardingPreset;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $name
 * @property int|null $parent_id
 * @property-read Category|null $parent
 * @property-read Collection<int, Category> $children
 * @property string $icon
 * @property string|null $image
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string $translated_name_plural
 * @property-read Collection<int, CustomAttribute> $customAttributes
 * @property-read Organization $organization
 */
#[Table('categories')]
#[Fillable(['parent_id', 'name', 'icon', 'image', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_name_plural'])]
#[OnboardingPreset(step: ItemCatalogStep::POSITION, file: 'data/categories.json', key: 'name', group: 'categories', icon: 'folder')]
class Category extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}'];

    /** @return BelongsTo<Category, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Category, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return BelongsToMany<CustomAttribute, $this> */
    public function customAttributes(): BelongsToMany
    {
        return $this->belongsToMany(CustomAttribute::class, 'category_custom_attribute')->using(InventoryPivot::class)->withPivot(['id', 'organization_id', 'extra', 'translations'])->withTimestamps();
    }
}
