<?php

namespace App\Settings;

use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Settings\Attributes\Setting;
use Skrynya\Laravel\Settings\Enums\SettingType;
use Skrynya\Laravel\Settings\Facades\Settings;

#[Setting(self::KEY, SettingType::Json, null, nullable: true, rules: ['array:location,floor,room,equipment,shelf,container,item,serial_number'])]
final class StickerPaletteSettings
{
    public const KEY = 'stickers.accent_colors';

    public const EXTRA_KEY = 'sticker_accent_colors';

    public const DEFAULTS = [
        'location' => '#d97706', 'floor' => '#4f46e5', 'room' => '#0891b2', 'equipment' => '#7c3aed',
        'shelf' => '#0d9488', 'container' => '#0284c7', 'item' => '#059669', 'serial_number' => '#2563eb',
    ];

    /** @return array<string,mixed> */
    public static function rules(string $field = 'accent_colors', bool $required = true): array
    {
        return [
            $field => [$required ? 'present' : 'sometimes', 'array:'.implode(',', array_keys(self::DEFAULTS))],
            $field.'.*' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
        ];
    }

    /**
     * Null or absent entries inherit. Ignore malformed historical data.
     *
     * @return array<array-key,mixed>
     */
    public static function normalize(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }
        $result = [];
        foreach (self::DEFAULTS as $key => $_) {
            $color = AppearanceSettings::accent($value[$key] ?? null);
            if ($color !== null) {
                $result[$key] = $color;
            }
        }

        return $result;
    }

    /** @return array<array-key,mixed> */
    public static function global(): array
    {
        return self::normalize(Settings::get(self::KEY));
    }

    /** @return array<array-key,mixed> */
    public static function organization(Organization $organization): array
    {
        return self::normalize($organization->getExtraKey(self::EXTRA_KEY));
    }

    /** @return array<array-key,mixed> */
    public static function globalEditor(): array
    {
        return ['overrides' => (object) self::global(), 'fallback' => self::DEFAULTS];
    }

    /** @return array<array-key,mixed> */
    public static function organizationEditor(Organization $organization): array
    {
        return ['overrides' => (object) self::organization($organization), 'fallback' => [...self::DEFAULTS, ...self::global()]];
    }

    /** @return array<array-key,mixed> */
    public static function effective(Organization $organization): array
    {
        return [...self::DEFAULTS, ...self::global(), ...self::organization($organization)];
    }

    /** @param array<array-key,mixed> $value */
    public static function setGlobal(array $value): void
    {
        $colors = self::normalize($value);
        if ($colors === []) {
            Settings::forget(self::KEY);
        } else {
            Settings::set(self::KEY, $colors);
        }
    }

    /** @param array<array-key,mixed> $value */
    public static function setOrganization(Organization $organization, array $value): void
    {
        DB::transaction(function () use ($organization, $value): void {
            $row = Organization::query()->whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $row->setExtraKey(self::EXTRA_KEY, self::normalize($value));
            $row->save();
        });
    }
}
