<?php

namespace App\Authorization\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class PermissionGroup
{
    public function __construct(
        public string $name,
        public string $icon,
    ) {}
}
