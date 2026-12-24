<?php

namespace App\Enums\Location;

enum LocationType: string
{
    case INTERNAL = 'internal';
    case EXTERNAL = 'external';
}
