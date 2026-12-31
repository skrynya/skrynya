<?php

namespace App\Models\Stickers;

use App\Http\Resources\Api\V1\Fields\PrintTemplateFieldResolver;
use App\Onboarding\StorageCatalogStep;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableTranslations;
use Skrynya\Laravel\JsonExtra\Attributes\ExtraField;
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
 * @property int|null $created_by_id
 * @property int|null $updated_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Organization $organization
 * @property string $name
 * @property string|null $description
 * @property list<string>|null $entity_types
 * @property bool $is_default
 * @property bool $is_system
 * @property string $printer_type
 * @property string $sheet_template
 * @property string|null $thermal_roll_size
 * @property string $color_schema
 * @property string $barcode_type
 * @property array<string, mixed> $options
 * @property list<array<string, mixed>> $items_config
 * @property-read string $translated_name
 * @property-read string|null $translated_description
 * @property array<string, mixed>|null $translations
 * @property array<string, mixed>|null $extra
 */
#[UseResource(AttributeResource::class)]
#[ResourceField('id')]
#[ResourceField('name', source: 'translated_name')]
#[ResourceField('description', source: 'translated_description')]
#[ResourceField('entity_types', resolver: PrintTemplateFieldResolver::class)]
#[ResourceField('printer_type')]
#[ResourceField('sheet_template')]
#[ResourceField('thermal_roll_size')]
#[ResourceField('color_schema')]
#[ResourceField('barcode_type')]
#[ResourceField('options', resolver: PrintTemplateFieldResolver::class)]
#[ResourceField('items_config', resolver: PrintTemplateFieldResolver::class)]
#[ResourceField('is_default')]
#[ResourceField('is_system')]
#[SearchableColumns(['name', 'description'])]
#[SearchableTranslations(['name', 'description'])]
#[Table('print_templates')]
#[Fillable(['name', 'description', 'entity_types', 'is_default', 'translations', 'extra'])]
#[Appends(['translated_name', 'translated_description'])]
#[ExtraField('printer_type', cast: 'string', default: 'standard')]
#[ExtraField('sheet_template', cast: 'string', default: 'standard_cut')]
#[ExtraField('thermal_roll_size', cast: 'string')]
#[ExtraField('color_schema', cast: 'string', default: 'type_colored')]
#[ExtraField('barcode_type', cast: 'string', default: 'qr')]
#[ExtraField('options', cast: 'array', default: ['show_ean' => true, 'show_image' => true, 'image_position' => 'left', 'image_print_target' => 'both', 'custom_footer_note' => ''])]
#[ExtraField('items_config', cast: 'array', default: [])]
#[OnboardingPreset(step: StorageCatalogStep::POSITION, file: 'data/print_templates.json', key: 'name', group: 'print_templates', icon: 'printer')]
class PrintTemplate extends Model
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;

    protected $attributes = ['extra' => '{}', 'is_default' => false, 'is_system' => false];

    protected function casts(): array
    {
        return ['entity_types' => 'array', 'is_default' => 'boolean', 'is_system' => 'boolean'];
    }

    public function appliesTo(string $entityType): bool
    {
        return empty($this->entity_types) || in_array('all', $this->entity_types, true) || in_array($entityType, $this->entity_types, true);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function forEntityType(Builder $query, ?string $entityType): Builder
    {
        if ($entityType === null || $entityType === '' || $entityType === 'all') {
            return $query;
        }

        return $query->where(fn (Builder $types) => $types->whereNull('entity_types')->orWhereJsonLength('entity_types', 0)->orWhereJsonContains('entity_types', 'all')->orWhereJsonContains('entity_types', $entityType));
    }
}
