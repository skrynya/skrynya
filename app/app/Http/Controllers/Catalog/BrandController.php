<?php

namespace App\Http\Controllers\Catalog;

use App\Authorization\Attributes\PermissionGroup;
use App\Services\Catalog\CatalogKind;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('brands', 'bookmark', scope: PermissionScope::Organization)]
#[Permission('brands.view', scope: PermissionScope::Organization)]
#[Permission('brands.create', scope: PermissionScope::Organization)]
#[Permission('brands.edit', scope: PermissionScope::Organization)]
#[Permission('brands.delete', scope: PermissionScope::Organization)]
final readonly class BrandController extends CatalogController
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Brands;
    }
}
