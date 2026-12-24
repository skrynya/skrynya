<?php

namespace App\Enums\SystemSettings;

enum ReferenceSort: string
{
    case NameAsc = 'name-asc';
    case NameDesc = 'name-desc';
    case Newest = 'newest';
    case Oldest = 'oldest';
}
