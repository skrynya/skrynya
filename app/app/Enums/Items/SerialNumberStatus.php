<?php

namespace App\Enums\Items;

enum SerialNumberStatus: string
{
    case AVAILABLE = 'available';
    case ATTACHED = 'attached';
    case MAINTENANCE = 'maintenance';
    case RETIRED = 'retired';
}
