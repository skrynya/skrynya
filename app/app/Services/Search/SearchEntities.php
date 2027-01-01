<?php

namespace App\Services\Search;

use App\Authorization\OrganizationAccessRequirements as Access;
use App\Authorization\PermissionNames as P;
use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\Floor\Floor;
use App\Models\General\Person;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\ItemCollection;
use App\Models\Items\SerialNumber;
use App\Models\Items\Tag;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Stickers\PrintTemplate;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Models\Storage\Vehicle;

final class SearchEntities
{
    public static function forModel(string $model): ?SearchEntity
    {
        return array_find(self::all(), fn (SearchEntity $entity) => $entity->model === $model);
    }

    /** @return array<string, SearchEntity> */
    public static function all(): array
    {
        $entities = [
            new SearchEntity('containers', Container::class, [P::CONTAINERS_VIEW], 'box', 'containers.show-id', 'container'),
            new SearchEntity('equipments', Equipment::class, [P::EQUIPMENTS_VIEW], 'archive', 'equipments.show', 'equipment'),
            new SearchEntity('shelves', Shelf::class, [P::EQUIPMENTS_VIEW, P::SHELFS_VIEW], 'panel-top', 'equipments.shelves.show', 'shelf'),
            new SearchEntity('locations', Location::class, [P::LOCATIONS_VIEW], 'map-pin', 'locations.show', 'location'),
            new SearchEntity('floors', Floor::class, Access::FLOORS_VIEW, 'layers', 'floors.show', 'floor'),
            new SearchEntity('rooms', Room::class, Access::ROOMS_VIEW, Room::DEFAULT_ICON, 'rooms.show', 'room'),
            new SearchEntity('persons', Person::class, [P::PERSONS_VIEW], 'user-round', 'persons.show', 'person'),
            new SearchEntity('vehicles', Vehicle::class, [P::VEHICLES_VIEW], 'car', 'vehicles.show', 'vehicle'),
            new SearchEntity('collections', ItemCollection::class, [P::COLLECTIONS_VIEW], 'disc', 'item-collections.show', 'collection'),
            new SearchEntity('serial_numbers', SerialNumber::class, [P::ITEMS_VIEW, P::SERIAL_NUMBERS_VIEW], 'hash', 'serial-numbers.show', 'serial'),
            new SearchEntity('brands', Brand::class, [P::BRANDS_VIEW], 'award', 'brands.show', 'record'),
            new SearchEntity('categories', Category::class, [P::CATEGORIES_VIEW], 'folder', 'categories.show', 'record'),
            new SearchEntity('tags', Tag::class, [P::TAGS_VIEW], 'tag', 'tags.show', 'record'),
            new SearchEntity('custom_attributes', CustomAttribute::class, [P::CUSTOM_ATTRIBUTES_VIEW], 'sliders-horizontal', 'custom-attributes.organization'),
            new SearchEntity('print_templates', PrintTemplate::class, [P::PRINT_TEMPLATES_VIEW], 'printer', 'print-templates.organization'),
        ];
        foreach (SystemSettingsSection::cases() as $section) {
            if ($section->isReference()) {
                $entities[] = new SearchEntity(str_replace('-', '_', $section->value), $section->model(), [match ($section) {
                    SystemSettingsSection::Countries => P::COUNTRIES_VIEW,
                    SystemSettingsSection::Currencies => P::CURRENCIES_VIEW,
                    SystemSettingsSection::Units => P::UNITS_OF_MEASUREMENT_VIEW,
                    SystemSettingsSection::UnitTypes => P::UNIT_OF_MEASUREMENT_TYPES_VIEW,
                    SystemSettingsSection::Icons => P::ICONS_VIEW,
                    default => throw new \LogicException('Not a reference directory.'),
                }], $section->icon(), 'system-settings.catalog', global: true, section: $section->value);
            }
        }

        return array_column($entities, null, 'key');
    }
}
