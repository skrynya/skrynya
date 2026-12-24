<?php

namespace App\Enums\Notifications;

enum NotificationType: string
{
    case INFO = 'info';
    case WARNING = 'warning';
    case ERROR = 'error';
    case SUCCESS = 'success';
}
