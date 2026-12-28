<?php

namespace App\Http\Controllers\Catalog;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Services\Catalog\CatalogKind;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('brands', 'bookmark', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::BRANDS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::BRANDS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::BRANDS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::BRANDS_DELETE, scope: PermissionScope::Organization)]
final readonly class BrandController extends CatalogController
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Brands;
    }
}
