<?php

use App\Models\Room\Room;
use App\Services\Catalog\CatalogKind;
use App\Services\Catalog\CatalogTypeFields;
use App\Services\CustomAttributes\AttributeScopes;

return [
    'serial-numbers' => array_combine(['status', 'item_id', 'location_type', 'has_image'], array_map(fn ($key) => [
        'label' => match ($key) {
            'status' => 'location.status', 'item_id' => 'serial_number.item', 'location_type' => 'serial_number.location', default => 'serial_number.image'
        },
        'icon' => match ($key) {
            'status' => 'activity', 'item_id' => 'package', 'location_type' => 'map-pin', default => 'image'
        },
        'kind' => 'choice', 'capability' => $key, 'optionSource' => $key,
        'options' => [['value' => null, 'label' => 'location.all', 'icon' => 'layers']],
    ], ['status', 'item_id', 'location_type', 'has_image'])),

    'item-collections' => [
        'status' => ['label' => 'location.status', 'icon' => 'activity', 'kind' => 'choice', 'options' => [
            ['value' => null, 'label' => 'location.all', 'icon' => 'layers', 'count' => 'total'],
            ['value' => 'active', 'label' => 'location.active', 'icon' => 'check', 'count' => 'active'],
            ['value' => 'inactive', 'label' => 'location.inactive', 'icon' => 'ban', 'count' => 'inactive'],
        ]],
        'contents' => ['label' => 'catalog.usage', 'icon' => 'package', 'kind' => 'flags', 'capability' => 'canViewItems', 'options' => [
            ['key' => 'has_items', 'value' => true, 'label' => 'collection.has_items', 'icon' => 'package', 'count' => 'has_items'],
        ]],
    ],
    'vehicles' => require __DIR__.'/vehicle_filters.php',
    'persons' => [
        'usage' => ['label' => 'catalog.usage', 'icon' => 'list-filter', 'kind' => 'flags', 'options' => [
            ['key' => 'has_vehicles', 'value' => true, 'label' => 'person.owned_vehicles', 'icon' => 'car', 'capability' => 'canViewVehicles', 'count' => 'has_vehicles'],
            ['key' => 'has_items', 'value' => true, 'label' => 'person.carried_items', 'icon' => 'package', 'capability' => 'canViewItems', 'count' => 'has_items'],
        ]],
    ],
    'rooms' => [
        'location_id' => ['label' => 'floor.location', 'icon' => 'map-pin', 'kind' => 'choice', 'capability' => 'canFilterLocations', 'optionSource' => 'locations', 'options' => [
            ['value' => null, 'label' => 'floor.all_locations', 'icon' => 'map-pinned', 'count' => 'all_locations'],
        ]],
        'floor_id' => ['label' => 'room.floor', 'icon' => 'layers', 'kind' => 'choice', 'optionSource' => 'floors', 'options' => [
            ['value' => null, 'label' => 'room.all_floors', 'icon' => 'layers', 'count' => 'all_floors'],
        ]],
        'status' => ['label' => 'location.status', 'icon' => 'activity', 'kind' => 'choice', 'options' => [
            ['value' => null, 'label' => 'location.all', 'icon' => 'layers', 'count' => 'total'],
            ['value' => 'active', 'label' => 'location.active', 'icon' => 'check', 'count' => 'active'],
            ['value' => 'inactive', 'label' => 'location.inactive', 'icon' => 'ban', 'count' => 'inactive'],
        ]],
        'structure' => ['label' => 'location.structure', 'icon' => 'sliders-horizontal', 'kind' => 'flags', 'options' => [
            ['key' => 'is_default', 'value' => true, 'label' => 'room.default', 'icon' => 'star', 'count' => 'default'],
            ['key' => 'has_equipments', 'value' => true, 'label' => 'floor.has_equipments', 'icon' => 'archive', 'count' => 'has_equipments', 'capability' => 'canViewEquipments'],
            ['key' => 'has_containers', 'value' => true, 'label' => 'floor.has_containers', 'icon' => 'box', 'count' => 'has_containers', 'capability' => 'canViewContainers'],
            ['key' => 'has_items', 'value' => true, 'label' => 'room.has_items', 'icon' => 'package', 'count' => 'has_items', 'capability' => 'canViewItems'],
            ['key' => 'has_vehicles', 'value' => true, 'label' => 'room.has_vehicles', 'icon' => 'car', 'count' => 'has_vehicles', 'capability' => 'canViewVehicles'],
        ]],
    ],
    'floors' => [
        'location_id' => [
            'label' => 'floor.location', 'icon' => 'map-pin', 'kind' => 'choice',
            'capability' => 'canFilterLocations', 'optionSource' => 'locations',
            'options' => [
                ['value' => null, 'label' => 'floor.all_locations', 'icon' => 'map-pinned', 'count' => 'all_locations'],
            ],
        ],
        'structure' => [
            'label' => 'location.structure', 'icon' => 'sliders-horizontal', 'kind' => 'flags',
            'options' => [
                ['key' => 'has_rooms', 'value' => true, 'label' => 'location.has_rooms', 'icon' => Room::DEFAULT_ICON, 'count' => 'has_rooms', 'capability' => 'canViewRooms'],
                ['key' => 'has_equipments', 'value' => true, 'label' => 'floor.has_equipments', 'icon' => 'archive', 'count' => 'has_equipments', 'capability' => 'canViewEquipments'],
                ['key' => 'has_containers', 'value' => true, 'label' => 'floor.has_containers', 'icon' => 'box', 'count' => 'has_containers', 'capability' => 'canViewContainers'],
            ],
        ],
    ],
    'locations' => [
        'type' => [
            'label' => 'location.fields.type',
            'icon' => 'map-pin',
            'kind' => 'choice',
            'options' => [
                ['value' => null, 'label' => 'location.all', 'icon' => 'layers', 'count' => 'total'],
                ['value' => 'internal', 'label' => 'location.internal', 'icon' => 'house', 'count' => 'internal'],
                ['value' => 'external', 'label' => 'location.external', 'icon' => 'globe', 'count' => 'external'],
            ],
        ],
        'status' => [
            'label' => 'location.status',
            'icon' => 'activity',
            'kind' => 'choice',
            'options' => [
                ['value' => null, 'label' => 'location.all', 'icon' => 'layers', 'count' => 'total'],
                ['value' => 'active', 'label' => 'location.active', 'icon' => 'check', 'count' => 'active'],
                ['value' => 'inactive', 'label' => 'location.inactive', 'icon' => 'ban', 'count' => 'inactive'],
            ],
        ],
        'structure' => [
            'label' => 'location.structure',
            'icon' => 'sliders-horizontal',
            'kind' => 'flags',
            'options' => [
                ['key' => 'has_floors', 'value' => true, 'label' => 'location.has_floors', 'icon' => 'layers', 'count' => 'has_floors', 'capability' => 'canViewFloors'],
                ['key' => 'has_rooms', 'value' => true, 'label' => 'location.has_rooms', 'icon' => Room::DEFAULT_ICON, 'count' => 'has_rooms', 'capability' => 'canViewRooms'],
            ],
        ],
    ],
    ...array_combine(array_column(CatalogKind::cases(), 'value'), array_map(function ($directory): array {
        $kind = CatalogKind::from($directory);
        $groups = [
            'usage' => ['label' => 'catalog.usage', 'icon' => 'box', 'kind' => 'choice', 'capability' => 'usage', 'options' => [
                ['value' => null, 'label' => 'location.all', 'icon' => 'layers'],
                ['value' => 'used', 'label' => 'catalog.used', 'icon' => 'check'],
                ['value' => 'unused', 'label' => 'catalog.unused', 'icon' => 'circle-dashed'],
            ]],
        ];
        foreach (CatalogTypeFields::filterRules($kind) as $key => $_) {
            $groups[$key] = ['label' => $key === 'status' ? 'location.status' : 'catalog.fields.'.($key === 'physical' ? 'is_physical' : 'supports_bundle_components'), 'icon' => 'activity', 'kind' => 'choice', 'options' => [
                ['value' => null, 'label' => 'location.all', 'icon' => 'layers'],
                ['value' => $key === 'status' ? 'active' : 'yes', 'label' => $key === 'status' ? 'location.active' : 'catalog.yes', 'icon' => 'check'],
                ['value' => $key === 'status' ? 'inactive' : 'no', 'label' => $key === 'status' ? 'location.inactive' : 'catalog.no', 'icon' => 'ban'],
            ]];
        }
        if ($kind->hasColor()) {
            $groups['color_family'] = ['label' => 'catalog.fields.color', 'icon' => 'palette', 'kind' => 'choice', 'capability' => 'color_family', 'optionSource' => 'color_family', 'options' => [
                ['value' => null, 'label' => 'location.all', 'icon' => 'layers'],
            ]];
        }
        if ($kind === CatalogKind::Categories) {
            $groups['children'] = ['label' => 'catalog.children', 'icon' => 'folder-tree', 'kind' => 'choice', 'options' => [
                ['value' => null, 'label' => 'location.all', 'icon' => 'layers'],
                ['value' => 'yes', 'label' => 'catalog.has_related', 'icon' => 'check'],
                ['value' => 'no', 'label' => 'catalog.no_related', 'icon' => 'ban'],
            ]];
            $groups['parent'] = ['label' => 'catalog.fields.parent_id', 'icon' => 'folder-tree', 'kind' => 'choice', 'capability' => 'parent', 'optionSource' => 'parent', 'options' => [
                ['value' => null, 'label' => 'location.all', 'icon' => 'layers'],
            ]];
        }
        foreach ($kind->associations() as $field => [, , $permission]) {
            $key = str_replace('_ids', '_id', $field);
            $groups[str_replace('_ids', '_presence', $field)] = ['label' => 'catalog.'.str_replace('_ids', '_presence', $field), 'icon' => 'link', 'kind' => 'choice', 'capability' => str_replace('_ids', '_presence', $field), 'options' => [
                ['value' => null, 'label' => 'location.all', 'icon' => 'layers'],
                ['value' => 'yes', 'label' => 'catalog.has_related', 'icon' => 'check'],
                ['value' => 'no', 'label' => 'catalog.no_related', 'icon' => 'ban'],
            ]];
            $groups[$key] = ['label' => 'catalog.fields.'.$field, 'icon' => match ($field) {
                'category_ids' => 'folder', 'brand_ids' => 'award', default => 'sliders-horizontal'
            }, 'kind' => 'choice', 'capability' => $key, 'optionSource' => $key, 'options' => [['value' => null, 'label' => 'location.all', 'icon' => 'layers']]];
        }

        return $groups;
    }, array_column(CatalogKind::cases(), 'value'))),
    'custom_attributes' => [
        'type' => ['label' => 'custom_attribute.fields.type', 'icon' => 'sliders-horizontal', 'kind' => 'choice', 'optionSource' => 'types', 'options' => [['value' => null, 'label' => 'location.all', 'icon' => 'layers', 'count' => 'total']]],
        'status' => ['label' => 'location.status', 'icon' => 'activity', 'kind' => 'choice', 'options' => [
            ['value' => null, 'label' => 'location.all', 'icon' => 'layers', 'count' => 'total'],
            ['value' => 'active', 'label' => 'location.active', 'icon' => 'check', 'count' => 'active'],
            ['value' => 'inactive', 'label' => 'location.inactive', 'icon' => 'ban', 'count' => 'inactive'],
        ]],
        'scope' => ['label' => 'common_ui.scope', 'icon' => 'target', 'kind' => 'choice', 'options' => [
            ['value' => null, 'label' => 'location.all', 'icon' => 'layers', 'count' => 'total'],
            ['value' => 'global', 'label' => 'custom_attribute.global', 'icon' => 'globe', 'count' => 'global'],
            ['value' => 'scoped', 'label' => 'custom_attribute.scoped', 'icon' => 'target', 'count' => 'scoped'],
        ]],
        'flags' => ['label' => 'common_ui.configuration', 'icon' => 'settings', 'kind' => 'flags', 'options' => [
            ['key' => 'is_required', 'value' => true, 'label' => 'custom_attribute.fields.is_required', 'icon' => 'asterisk', 'count' => 'is_required'],
            ['key' => 'is_filterable', 'value' => true, 'label' => 'custom_attribute.fields.is_filterable', 'icon' => 'filter', 'count' => 'is_filterable'],
            ['key' => 'is_searchable', 'value' => true, 'label' => 'custom_attribute.fields.is_searchable', 'icon' => 'search', 'count' => 'is_searchable'],
        ]],
        ...array_combine(array_map(fn ($key) => str_replace('_ids', '_id', $key), array_keys(AttributeScopes::RELATIONS)), array_map(fn ($key) => [
            'label' => 'custom_attribute.fields.'.$key, 'icon' => 'tag', 'kind' => 'choice', 'capability' => $key, 'optionSource' => str_replace('_ids', '_id', $key),
            'options' => [['value' => null, 'label' => 'location.all', 'icon' => 'layers']],
        ], array_keys(AttributeScopes::RELATIONS))),
    ],
];
