<?php

namespace App\Enums\Items;

enum SerialNumberStatus: string
{
    case AVAILABLE = 'available';
    case ATTACHED = 'attached';
    case BUNDLED = 'bundled';
    case MAINTENANCE = 'maintenance';
    case RETIRED = 'retired';
}
