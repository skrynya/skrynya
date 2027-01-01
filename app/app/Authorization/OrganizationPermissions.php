<?php

namespace App\Authorization;

use App\Authorization\Attributes\PermissionGroup;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

/** Temporary registry for permissions whose corresponding operations are not yet migrated. */
#[PermissionGroup('equipments', 'archive', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENTS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENTS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENTS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENTS_DELETE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::EQUIPMENTS_LAYOUT_EDIT, scope: PermissionScope::Organization)]
#[PermissionGroup('shelfs', 'shelving-unit', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SHELFS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SHELFS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SHELFS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SHELFS_DELETE, scope: PermissionScope::Organization)]
#[PermissionGroup('serial_numbers', 'scan-line', scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_VIEW, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_CREATE, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_EDIT, scope: PermissionScope::Organization)]
#[Permission(PermissionNames::SERIAL_NUMBERS_DELETE, scope: PermissionScope::Organization)]
final class OrganizationPermissions {}
