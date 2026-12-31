<?php

namespace App\Models\General;

use App\Forms\Attributes\DeleteConfirmation;
use App\Onboarding\CatalogStep;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Enums\ResourceCast;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\DatabaseSearch\Concerns\DatabaseSearchable;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Onboarding\Attributes\OnboardingPreset;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;

/**
 * @property int $id
 * @property string $name
 * @property array<string, mixed>|null $extra
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[DeleteConfirmation(
    titleKey: 'system_settings.dialogs.icons.delete',
    descriptionKey: 'system_settings.delete_confirm',
    noticeKeys: ['system_settings.delete_icon_notice'],
)]
#[Table('icons')]
#[Fillable(['name', 'extra'])]
#[OnboardingPreset(step: CatalogStep::POSITION, file: 'data/icons.json', key: 'name', group: 'icons', icon: 'image')]
#[FormField('name', new Components\IconPicker, labelKey: 'system_settings.fields.name', order: 10, required: true, props: ['fallback' => 'image'])]
#[UseResource(AttributeResource::class)]
#[ResourceField('id', cast: ResourceCast::Integer)]
#[ResourceField('name')]
#[SearchableColumns(['name'])]
class Icon extends Model
{
    use DatabaseSearchable, HasExtraData, HasShortflakeId;

    protected $attributes = ['extra' => '{}'];
}
