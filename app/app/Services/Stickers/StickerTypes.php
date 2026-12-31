<?php

namespace App\Services\Stickers;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Floor\Floor;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use Illuminate\Database\Eloquent\Model;

final class StickerTypes
{
    /** @var array<string, class-string<Model>> */
    public const MODELS = [
        'item' => Item::class, 'serial_number' => SerialNumber::class, 'container' => Container::class,
        'equipment' => Equipment::class, 'shelf' => Shelf::class, 'location' => Location::class, 'floor' => Floor::class, 'room' => Room::class,
    ];

    public static function allowed(string $type, PermissionSet $permissions): bool
    {
        return match ($type) {
            'item' => $permissions->allows(PermissionNames::ITEMS_VIEW),
            'serial_number' => $permissions->allows(PermissionNames::ITEMS_VIEW, PermissionNames::SERIAL_NUMBERS_VIEW),
            'container' => $permissions->allows(PermissionNames::CONTAINERS_VIEW),
            'equipment' => $permissions->allows(PermissionNames::EQUIPMENTS_VIEW),
            'shelf' => $permissions->allows(PermissionNames::EQUIPMENTS_VIEW, PermissionNames::SHELFS_VIEW),
            'location' => $permissions->allows(PermissionNames::LOCATIONS_VIEW),
            'floor' => $permissions->allows(...OrganizationAccessRequirements::FLOORS_VIEW),
            'room' => $permissions->allows(...OrganizationAccessRequirements::ROOMS_VIEW),
            default => false,
        };
    }

    /** @return list<string> */
    public static function visible(PermissionSet $permissions): array
    {
        return array_values(array_filter(array_keys(self::MODELS), fn ($type) => self::allowed($type, $permissions)));
    }
}
