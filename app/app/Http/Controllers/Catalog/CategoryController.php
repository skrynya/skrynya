<?php

namespace App\Http\Controllers\Catalog;

use App\Authorization\Attributes\PermissionGroup;
use App\Services\Catalog\CatalogKind;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('categories', 'folder', scope: PermissionScope::Organization)]
#[Permission('categories.view', scope: PermissionScope::Organization)]
#[Permission('categories.create', scope: PermissionScope::Organization)]
#[Permission('categories.edit', scope: PermissionScope::Organization)]
#[Permission('categories.delete', scope: PermissionScope::Organization)]
final readonly class CategoryController extends CatalogController
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Categories;
    }
}
