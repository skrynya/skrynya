<?php

namespace App\Models\General;

use App\Forms\Attributes\DeleteConfirmation;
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
class Country extends BaseCountry {}
