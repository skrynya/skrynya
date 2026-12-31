<?php

use App\Models\Room\Room;

return [
    // Presentation and order are configurable. Domain readers authorize sources and actions.
    'locations' => [
        'floors' => [
            'label' => 'location.floors', 'icon' => 'layers', 'empty' => 'location.no_floors',
            'action' => ['key' => 'add-floor', 'label' => 'location.add_floor', 'icon' => 'plus', 'capability' => 'canCreateFloor'],
        ],
        'rooms' => ['label' => 'floor.rooms', 'icon' => Room::DEFAULT_ICON, 'empty' => 'floor.no_records'],
        'equipments' => ['label' => 'floor.equipments', 'icon' => 'archive', 'empty' => 'floor.no_records'],
        'containers' => ['label' => 'floor.containers', 'icon' => 'box', 'empty' => 'floor.no_records'],
    ],
    'rooms' => [
        'equipments' => ['label' => 'floor.equipments', 'icon' => 'archive', 'empty' => 'floor.no_records'],
        'containers' => ['label' => 'floor.containers', 'icon' => 'box', 'empty' => 'floor.no_records'],
        'items' => ['label' => 'room.items', 'icon' => 'package', 'empty' => 'floor.no_records'],
        'vehicles' => ['label' => 'room.vehicles', 'icon' => 'car', 'empty' => 'floor.no_records'],
        'layout' => ['label' => 'room.layout', 'icon' => 'box', 'empty' => 'floor.no_records'],
    ],
    'persons' => [
        'owned_vehicles' => ['label' => 'person.owned_vehicles', 'icon' => 'car', 'empty' => 'floor.no_records'],
        'owned_containers' => ['label' => 'person.owned_containers', 'icon' => 'box', 'empty' => 'floor.no_records'],
        'owned_items' => ['label' => 'person.owned_items', 'icon' => 'package', 'empty' => 'floor.no_records'],
        'owned_serials' => ['label' => 'person.owned_serials', 'icon' => 'scan-line', 'empty' => 'floor.no_records'],
        'carried_items' => ['label' => 'person.carried_items', 'icon' => 'package', 'empty' => 'floor.no_records'],
    ],
    'vehicles' => [
        'items' => ['label' => 'room.items', 'icon' => 'package', 'empty' => 'floor.no_records'],
        'containers' => ['label' => 'floor.containers', 'icon' => 'box', 'empty' => 'floor.no_records'],
    ],
    'floors' => [
        'rooms' => ['label' => 'floor.rooms', 'icon' => Room::DEFAULT_ICON, 'empty' => 'floor.no_records', 'action' => ['key' => 'add-room', 'label' => 'room.create_title', 'icon' => 'plus', 'capability' => 'canCreateRoom']],
        'equipments' => ['label' => 'floor.equipments', 'icon' => 'archive', 'empty' => 'floor.no_records'],
        'containers' => ['label' => 'floor.containers', 'icon' => 'box', 'empty' => 'floor.no_records'],
    ],
];
