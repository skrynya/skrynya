<?php

namespace App\Http\Controllers\Catalog;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Services\Catalog\CatalogKind;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('item_types', 'boxes', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEM_TYPES_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEM_TYPES_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEM_TYPES_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEM_TYPES_DELETE, scope: PermissionScope::Organization)]
final readonly class ItemTypeController extends CatalogController
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::ItemTypes;
    }
}
