<?php

namespace App\Settings;

use App\Models\Values\Theme;
use App\Models\Values\ThemePalette;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Settings\Attributes\Setting;
use Skrynya\Laravel\Settings\Enums\SettingType;
use Skrynya\Laravel\Settings\Facades\Settings;

#[Setting(self::ACCENT, SettingType::String, null, nullable: true, rules: ['regex:/^#[0-9a-fA-F]{6}$/D'])]
#[Setting(self::THEME, SettingType::Json, null, nullable: true, rules: ['array:light,dark'])]
final class AppearanceSettings
{
    public const string ACCENT = 'appearance.accent_color';

    public const string THEME = 'appearance.theme';

    public const array ACCENT_RULES = ThemePalette::COLOR_RULES;

    public static function accent(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/D', $value) === 1
            ? strtolower($value)
            : null;
    }

    private static function read(mixed $theme, mixed $legacyAccent): Theme
    {
        if ($theme !== null) {
            try {
                return Theme::fromExtra($theme);
            } catch (InvalidArgumentException) {
                // A malformed historical setting must not prevent workspace access.
            }
        }

        return Theme::fromAccent(self::accent($legacyAccent));
    }

    public static function globalTheme(): Theme
    {
        $stored = Settings::get(self::THEME);

        return self::read($stored, $stored === null ? Settings::get(self::ACCENT) : null);
    }

    public static function organizationTheme(?Organization $org): Theme
    {
        return self::read($org?->getExtraKey('theme'), $org?->getExtraKey('accent_color'));
    }

    public static function globalEffectiveTheme(): Theme
    {
        return Theme::defaults()->overlay(self::globalTheme());
    }

    /** @param array<string,mixed>|null $patch */
    public static function setGlobalTheme(?array $patch): Theme
    {
        return DB::transaction(function () use ($patch): Theme {
            $theme = self::globalTheme()->patch($patch);
            Settings::set(self::THEME, $theme->toExtra());
            Settings::forget(self::ACCENT);

            return $theme;
        });
    }

    /** Preserve old accent-only clients without changing the other palette colors. */
    public static function setGlobalAccent(?string $color): void
    {
        DB::transaction(function () use ($color): void {
            if (Settings::get(self::THEME) !== null) {
                Settings::set(self::THEME, self::globalTheme()->withAccent($color)->toExtra());
            }
            if ($color === null) {
                Settings::forget(self::ACCENT);
            } else {
                Settings::set(self::ACCENT, $color);
            }
        });
    }
}
