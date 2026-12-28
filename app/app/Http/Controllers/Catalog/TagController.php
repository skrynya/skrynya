<?php

namespace App\Http\Controllers\Catalog;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Services\Catalog\CatalogKind;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('tags', 'tag', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::TAGS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::TAGS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::TAGS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::TAGS_DELETE, scope: PermissionScope::Organization)]
final readonly class TagController extends CatalogController
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Tags;
    }
}
