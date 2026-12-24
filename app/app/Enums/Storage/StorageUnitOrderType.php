<?php

namespace App\Enums\Storage;

enum StorageUnitOrderType: string
{
    case TOP_TO_BOTTOM = 'top_to_bottom';
    case BOTTOM_TO_TOP = 'bottom_to_top';

    /**
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
