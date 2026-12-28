<?php

return [
    'custom' => [
        'url' => ['alpha_dash' => 'The identifier may contain only Latin letters, digits, hyphens, and underscores.'],
    ],
    'attributes' => [
        'url' => 'identifier',
        'friendly_name' => 'room name',
        'display_label' => 'floor name',
        'dimension.width' => 'width',
        'dimension.length' => 'length',
        'dimension.height' => 'height',
        'dimension.unit' => 'unit of measurement',
        'options.*.color' => 'option background color',
        'options.*.foreground_color' => 'option text and icon color',
    ],
];
