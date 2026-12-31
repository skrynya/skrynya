<?php

namespace App\Services\Equipment;

use App\Models\Storage\Equipment;

final class CabinetAppearance
{
    // The legacy archive already stores its cabinet-level color at this path.
    private const string WALL_COLOR = 'cabinet_overview.wall_color';

    private const string HEX_COLOR = '/^#[0-9a-fA-F]{6}$/D';

    public static function wallColor(Equipment $equipment): ?string
    {
        $color = $equipment->getExtraKey(self::WALL_COLOR);

        return is_string($color) && preg_match(self::HEX_COLOR, $color) ? strtolower($color) : null;
    }

    /** @return array<string,mixed> */
    public static function rules(): array
    {
        return ['wall_color' => ['present', 'nullable', 'string', 'regex:'.self::HEX_COLOR]];
    }

    public static function saveWallColor(Equipment $equipment, ?string $color): void
    {
        $equipment->setExtraKey(self::WALL_COLOR, $color === null ? null : strtolower($color));
        $equipment->save();
    }
}
