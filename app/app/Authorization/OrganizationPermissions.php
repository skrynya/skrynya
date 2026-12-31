<?php

namespace App\Authorization;

use App\Authorization\Attributes\PermissionGroup;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

/** Temporary registry for permissions whose corresponding operations are not yet migrated. */
#[PermissionGroup('persons', 'user-round', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::PERSONS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::PERSONS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::PERSONS_EDIT, scope: PermissionScope::Organization)]
#[PermissionGroup('vehicles', 'car', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::VEHICLES_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::VEHICLES_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::VEHICLES_EDIT, scope: PermissionScope::Organization)]
#[PermissionGroup('equipments', 'archive', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENTS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENTS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENTS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENTS_DELETE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENTS_LAYOUT_EDIT, scope: PermissionScope::Organization)]
#[PermissionGroup('equipment_types', 'archive', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENT_TYPES_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENT_TYPES_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENT_TYPES_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENT_TYPES_DELETE, scope: PermissionScope::Organization)]
#[PermissionGroup('shelfs', 'shelving-unit', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SHELFS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SHELFS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SHELFS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SHELFS_DELETE, scope: PermissionScope::Organization)]
#[PermissionGroup('container_types', 'boxes', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CONTAINER_TYPES_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CONTAINER_TYPES_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CONTAINER_TYPES_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::CONTAINER_TYPES_DELETE, scope: PermissionScope::Organization)]
#[PermissionGroup('item_types', 'boxes', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEM_TYPES_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEM_TYPES_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEM_TYPES_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::ITEM_TYPES_DELETE, scope: PermissionScope::Organization)]
#[PermissionGroup('serial_numbers', 'scan-line', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_DELETE, scope: PermissionScope::Organization)]
#[PermissionGroup('collections', 'disc', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::COLLECTIONS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::COLLECTIONS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::COLLECTIONS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::COLLECTIONS_DELETE, scope: PermissionScope::Organization)]
final class OrganizationPermissions {}
