<?php

return [
    // Presentation and order are configurable. Domain readers authorize sources and actions.
    'locations' => [
        'floors' => [
            'label' => 'location.floors', 'icon' => 'layers', 'empty' => 'location.no_floors',
            'action' => ['key' => 'add-floor', 'label' => 'location.add_floor', 'icon' => 'plus', 'capability' => 'canCreateFloor'],
        ],
        'rooms' => ['label' => 'floor.rooms', 'icon' => 'house', 'empty' => 'floor.no_records'],
        'equipments' => ['label' => 'floor.equipments', 'icon' => 'archive', 'empty' => 'floor.no_records'],
        'containers' => ['label' => 'floor.containers', 'icon' => 'box', 'empty' => 'floor.no_records'],
    ],
    'floors' => [
        'rooms' => ['label' => 'floor.rooms', 'icon' => 'house', 'empty' => 'floor.no_records'],
        'equipments' => ['label' => 'floor.equipments', 'icon' => 'archive', 'empty' => 'floor.no_records'],
        'containers' => ['label' => 'floor.containers', 'icon' => 'box', 'empty' => 'floor.no_records'],
    ],
];
