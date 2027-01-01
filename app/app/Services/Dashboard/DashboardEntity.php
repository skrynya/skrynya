<?php

namespace App\Services\Dashboard;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Floor\Floor;
use App\Models\General\Person;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemCollection;
use App\Models\Items\ItemType;
use App\Models\Items\SerialNumber;
use App\Models\Items\Tag;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\ContainerType;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentType;
use App\Models\Storage\Shelf;
use App\Models\Storage\Vehicle;
use Illuminate\Database\Eloquent\Model;

enum DashboardEntity: string
{
    case Items = 'items';
    case Containers = 'containers';
    case Equipment = 'equipments';
    case Serials = 'serial_numbers';
    case Locations = 'locations';
    case Floors = 'floors';
    case Rooms = 'rooms';
    case Shelves = 'shelfs';
    case Vehicles = 'vehicles';
    case Persons = 'persons';
    case Collections = 'item_collections';
    case Brands = 'brands';
    case Categories = 'categories';
    case Tags = 'tags';
    case Attributes = 'custom_attributes';
    case ItemTypes = 'item_types';
    case ContainerTypes = 'container_types';
    case EquipmentTypes = 'equipment_types';

    /** @return class-string<Model> */
    public function model(): string
    {
        return match ($this) {
            self::Items => Item::class,
            self::Containers => Container::class,
            self::Equipment => Equipment::class,
            self::Serials => SerialNumber::class,
            self::Locations => Location::class,
            self::Floors => Floor::class,
            self::Rooms => Room::class,
            self::Shelves => Shelf::class,
            self::Vehicles => Vehicle::class,
            self::Persons => Person::class,
            self::Collections => ItemCollection::class,
            self::Brands => Brand::class,
            self::Categories => Category::class,
            self::Tags => Tag::class,
            self::Attributes => CustomAttribute::class,
            self::ItemTypes => ItemType::class,
            self::ContainerTypes => ContainerType::class,
            self::EquipmentTypes => EquipmentType::class,
        };
    }

    public function visible(PermissionSet $permissions): bool
    {
        return OrganizationAccessRequirements::allows($permissions, $this === self::Collections ? 'collections' : $this->value)
            && match ($this) {
                self::Serials => $permissions->allows(PermissionNames::ITEMS_VIEW),
                self::Shelves => $permissions->allows(PermissionNames::EQUIPMENTS_VIEW),
                default => true,
            };
    }

    public function spatial(): bool
    {
        return in_array($this, [self::Items, self::Containers, self::Equipment, self::Serials, self::Locations, self::Floors, self::Rooms, self::Shelves, self::Vehicles], true);
    }

    public function label(Model $row): string
    {
        return (string) match ($this) {
            self::Serials => $row->getAttribute('serial_number'),
            self::Persons => $row->getAttribute('display_name'),
            self::Floors => $row->getAttribute('name'),
            self::Rooms => $row->getAttribute('translated_friendly_name') ?? $row->getAttribute('friendly_name') ?? $row->getAttribute('room_number'),
            default => $row->getAttribute('translated_name') ?? $row->getAttribute('name') ?? $row->getAttribute('friendly_name') ?? $row->getAttribute('code'),
        };
    }
}
