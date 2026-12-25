<?php

namespace App\Http\Controllers\Catalog;

use App\Authorization\Attributes\PermissionGroup;
use App\Services\Catalog\CatalogKind;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('tags', 'tag', scope: PermissionScope::Organization)]
#[Permission('tags.view', scope: PermissionScope::Organization)]
#[Permission('tags.create', scope: PermissionScope::Organization)]
#[Permission('tags.edit', scope: PermissionScope::Organization)]
#[Permission('tags.delete', scope: PermissionScope::Organization)]
final readonly class TagController extends CatalogController
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Tags;
    }
}
