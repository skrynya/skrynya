<?php

namespace App\Http\Requests\Organizations;

use App\Forms\Components\ThemeInput;
use App\Models\Values\Theme;
use App\Settings\AppearanceSettings;
use Skrynya\Laravel\FormSchema\Attributes\FormField;
use Skrynya\Laravel\FormSchema\Components\IconPicker;
use Skrynya\Laravel\FormSchema\Components\Input;
use Skrynya\Laravel\FormSchema\Components\LogoPicker;
use Skrynya\Laravel\FormSchema\Components\Textarea;

#[FormField('name', new Input, labelKey: 'organizations.name', order: 10, required: true, props: ['maxlength' => 255])]
#[FormField('description', new Textarea, labelKey: 'organizations.description_label', order: 20, props: ['maxlength' => 2000, 'rows' => 3])]
#[FormField('icon', new IconPicker, labelKey: 'organizations.icon', order: 30, props: ['fallback' => 'building-2'])]
#[FormField('theme', new ThemeInput, labelKey: 'appearance.theme_palette', order: 40, group: 'theme', props: ['inherit' => true])]
#[FormField('logo', new LogoPicker, labelKey: 'organizations.logo', order: 50, group: 'appearance', descriptionKey: 'organizations.logo_hint')]
#[FormField('qr_logo', new LogoPicker, labelKey: 'organizations.qr_logo', order: 60, group: 'appearance', descriptionKey: 'organizations.qr_logo_hint', props: ['crop' => false])]
final class OrganizationFields
{
    /** @return array<string, list<string|OrganizationLogoRule>> */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'icon' => ['nullable', 'string', 'max:128', 'regex:/^[a-z0-9][a-z0-9-]*(?::[a-z0-9][a-z0-9-]*)?$/D'],
            'accent_color' => AppearanceSettings::ACCENT_RULES,
            ...Theme::rules(),
            'logo' => ['nullable', 'string', 'max:174800', new OrganizationLogoRule],
            'qr_logo' => ['nullable', 'string', 'max:174800', new OrganizationLogoRule],
        ];
    }
}
