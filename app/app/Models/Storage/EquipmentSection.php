<?php

namespace App\Models\Storage;

use App\Forms\Components\DimensionInput;
use App\Forms\Options\DimensionUnitOptions;
use App\Services\Measurements\DimensionFields;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Measurements\Thickness;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $equipment_id
 * @property string $section
 * @property string|null $friendly_name
 * @property Dimension|null $dimension
 * @property Thickness|null $thickness
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $translated_name
 * @property-read string $translated_friendly_name
 * @property-read Organization $organization
 * @property-read Equipment $equipment
 * @property-read Collection<int, Shelf> $shelfs
 */
#[FormField('section', new Components\Input, labelKey: 'equipment.section_code', order: 10, required: true, props: ['maxlength' => 100])]
#[FormField('friendly_name', new Components\Input, labelKey: 'equipment.section_name', order: 20, props: ['maxlength' => 255])]
#[FormField('dimension', new DimensionInput, labelKey: 'measurements.dimensions', order: 30, optionsProvider: DimensionUnitOptions::class, props: DimensionFields::EDITOR_PROPS)]
#[FormField('thickness_mm', new Components\Number, labelKey: 'equipment.thickness_mm', order: 40, props: ['min' => 0.1, 'max' => 1000, 'step' => 0.1])]
#[Table('equipment_sections')]
#[Fillable(['equipment_id', 'section', 'friendly_name', 'dimension', 'thickness', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_friendly_name'])]
class EquipmentSection extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}'];

    protected function casts(): array
    {
        return [
            'dimension' => Dimension::class,
            'thickness' => Thickness::class,
        ];
    }

    public function getTranslatedNameAttribute(): string
    {
        return $this->translated_friendly_name;
    }

    public function getTranslatedFriendlyNameAttribute(): string
    {
        $name = $this->getTranslation('friendly_name', useFallback: false) ?? $this->getTranslation('name', useFallback: false);
        if (is_string($name) && $name !== '') {
            return $name;
        }

        if ($this->friendly_name !== null && $this->friendly_name !== '') {
            return $this->friendly_name;
        }

        return match ($this->section) {
            'left', 'center', 'right' => __('equipment.sections.'.$this->section),
            default => __('equipment.section', ['section' => $this->section]),
        };
    }

    /** @return BelongsTo<Equipment, $this> */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    /** @return HasMany<Shelf, $this> */
    public function shelfs(): HasMany
    {
        return $this->hasMany(Shelf::class, 'equipment_section_id')->orderBy('order_position');
    }
}
