<?php

namespace App\Enums;

enum SerialNumberStatus: string
{
    case AVAILABLE = 'available';
    case ATTACHED = 'attached';
    case MAINTENANCE = 'maintenance';
    case RETIRED = 'retired';
}
