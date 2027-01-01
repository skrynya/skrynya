<?php

namespace App\Http\Controllers\Catalog;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Services\Catalog\CatalogKind;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('equipment_types', 'archive', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENT_TYPES_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENT_TYPES_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENT_TYPES_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENT_TYPES_DELETE, scope: PermissionScope::Organization)]
final readonly class EquipmentTypeController extends CatalogController
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::EquipmentTypes;
    }
}
