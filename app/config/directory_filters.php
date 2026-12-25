<?php

use App\Models\Room\Room;

return [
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
];
