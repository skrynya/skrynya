<?php

namespace App\Authorization\Attributes;

use App\Enums\Authorization\PermissionTone;
use Attribute;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

/** A common operation, or a full permission name for a scope-specific override. */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class PermissionOperation
{
    public function __construct(
        public string $name,
        public string $icon,
        public PermissionTone $tone = PermissionTone::Neutral,
        public ?PermissionScope $scope = null,
    ) {}
}
