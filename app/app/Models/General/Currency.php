<?php

namespace App\Models\General;

use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Enums\ResourceCast;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableTranslations;
use Skrynya\Laravel\DatabaseSearch\Concerns\DatabaseSearchable;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
use Skrynya\Laravel\LocalizationData\Models\Currency as BaseCurrency;

#[DeleteConfirmation(
    titleKey: 'system_settings.dialogs.currencies.delete',
    descriptionKey: 'system_settings.delete_confirm',
    noticeKeys: ['system_settings.delete_notice', 'system_settings.delete_reference_links'],
)]
#[FormField('name', new Components\Input, labelKey: 'system_settings.fields.name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('code', new Components\Input, labelKey: 'system_settings.fields.code', order: 20, required: true, props: ['maxlength' => 3])]
#[FormField('sign', new Components\Input, labelKey: 'system_settings.fields.sign', order: 30, props: ['maxlength' => 255])]
#[FormField('icon', new Components\IconPicker, labelKey: 'system_settings.fields.icon', order: 40, props: ['fallback' => 'coins'])]
#[UseResource(AttributeResource::class)]
#[ResourceField('id', cast: ResourceCast::Integer)]
#[ResourceField('name')]
#[ResourceField('translated_name')]
#[ResourceField('code')]
#[ResourceField('sign')]
#[ResourceField('icon')]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[SearchableColumns(['name', 'code', 'sign'])]
#[SearchableTranslations(['name', 'friendly_name'])]
class Currency extends BaseCurrency
{
    use DatabaseSearchable;
}
