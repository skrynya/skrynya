<?php

namespace App\Models\General;

use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\Fields\TranslationsResolver;
use App\Models\Items\Item;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Skrynya\Laravel\ApiResources\AttributeResource;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Enums\ResourceCast;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableColumns;
use Skrynya\Laravel\DatabaseSearch\Attributes\SearchableTranslations;
use Skrynya\Laravel\DatabaseSearch\Concerns\DatabaseSearchable;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components;
use Skrynya\Laravel\LocalizationData\Models\Country as BaseCountry;

#[DeleteConfirmation(
    titleKey: 'system_settings.dialogs.countries.delete',
    descriptionKey: 'system_settings.delete_confirm',
    noticeKeys: ['system_settings.delete_notice', 'system_settings.delete_reference_links'],
)]
#[FormField('name', new Components\Input, labelKey: 'system_settings.fields.name', order: 10, required: true, translatable: true, props: ['maxlength' => 255])]
#[FormField('code', new Components\Input, labelKey: 'system_settings.fields.code', order: 20, required: true, props: ['maxlength' => 2])]
#[FormField('iso3', new Components\Input, labelKey: 'system_settings.fields.iso3', order: 30, props: ['maxlength' => 3])]
#[FormField('numeric_code', new Components\Input, labelKey: 'system_settings.fields.numeric_code', order: 40, props: ['maxlength' => 3])]
#[FormField('capital', new Components\Input, labelKey: 'system_settings.fields.capital', order: 50, translatable: true, props: ['maxlength' => 255])]
#[FormField('phone_code', new Components\Input, labelKey: 'system_settings.fields.phone_code', order: 60, props: ['maxlength' => 255])]
#[FormField('is_active', new Components\SwitchInput, labelKey: 'system_settings.fields.is_active', order: 70, required: true)]
#[UseResource(AttributeResource::class)]
#[ResourceField('id', cast: ResourceCast::Integer)]
#[ResourceField('name')]
#[ResourceField('translated_name')]
#[ResourceField('code')]
#[ResourceField('iso3')]
#[ResourceField('numeric_code')]
#[ResourceField('phone_code')]
#[ResourceField('capital')]
#[ResourceField('translated_capital')]
#[ResourceField('is_active')]
#[ResourceField('translations', detail: true, resolver: TranslationsResolver::class)]
#[SearchableColumns(['name', 'code', 'iso3', 'capital', 'phone_code'])]
#[SearchableTranslations(['name', 'friendly_name', 'capital'])]
class Country extends BaseCountry
{
    use DatabaseSearchable;

    /** @return HasMany<Item, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'country_id');
    }
}
