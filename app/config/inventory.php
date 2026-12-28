<?php

use App\Models\Room\Room;

return [
    // Presentation only: the allowed morph types and permissions remain in domain code.
    'icons' => [
        'location' => 'map-pin',
        'floor' => 'layers',
        'room' => Room::DEFAULT_ICON,
        'equipment' => 'archive',
        'shelf' => 'panel-top',
        'vehicle' => 'car',
        'container' => 'box',
        'item' => 'package',
    ],
    // A parent selector can have a distinct icon from the entity's ordinary presentation.
    'parent_icons' => [
        'room' => 'door-open',
    ],
    'fallback_icon' => 'box',
];
