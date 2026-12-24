<?php

namespace App\Settings;

use Skrynya\Laravel\Settings\Attributes\Setting;
use Skrynya\Laravel\Settings\Enums\SettingType;

#[Setting(self::ACCENT, SettingType::String, null, nullable: true, rules: ['regex:/^#[0-9a-fA-F]{6}$/D'])]
final class AppearanceSettings
{
    public const string ACCENT = 'appearance.accent_color';

    public const array ACCENT_RULES = ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'];

    public static function accent(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/D', $value) === 1
            ? strtolower($value)
            : null;
    }
}
