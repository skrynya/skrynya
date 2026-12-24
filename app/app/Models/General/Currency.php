<?php

namespace App\Models\General;

use App\Forms\Attributes\DeleteConfirmation;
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
class Currency extends BaseCurrency {}
