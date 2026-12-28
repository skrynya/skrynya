<?php

namespace App\Http\Controllers\Catalog;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Services\Catalog\CatalogKind;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('categories', 'folder', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CATEGORIES_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CATEGORIES_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CATEGORIES_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CATEGORIES_DELETE, scope: PermissionScope::Organization)]
final readonly class CategoryController extends CatalogController
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Categories;
    }
}
