<?php

namespace App\Services\Inventory;

final class InventoryIcons
{
    public static function for(string $type): string
    {
        return config('inventory.icons.'.$type, config('inventory.fallback_icon', 'box'));
    }

    public static function parent(string $type): string
    {
        return config('inventory.parent_icons.'.$type, self::for($type));
    }
}
