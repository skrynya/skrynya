<?php

return [
    'brand_id' => ['label' => 'vehicle.brand', 'icon' => 'award', 'kind' => 'choice', 'capability' => 'canViewBrands', 'optionSource' => 'brand_id', 'options' => [['value' => null, 'label' => 'location.all', 'icon' => 'layers']]],
    'owner_person_id' => ['label' => 'vehicle.owner', 'icon' => 'user-round', 'kind' => 'choice', 'capability' => 'canViewOwners', 'optionSource' => 'owner_person_id', 'options' => [['value' => null, 'label' => 'location.all', 'icon' => 'layers']]],
    'room_id' => ['label' => 'vehicle.parking', 'icon' => 'square-parking', 'kind' => 'choice', 'capability' => 'canViewRooms', 'optionSource' => 'room_id', 'options' => [['value' => null, 'label' => 'location.all', 'icon' => 'layers']]],
];
