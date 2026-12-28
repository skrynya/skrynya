<?php

namespace App\Authorization;

use App\Authorization\Attributes\PermissionGroup;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

/** Temporary registry for permissions whose corresponding operations are not yet migrated. */
#[Permission(PermissionNames::USERS_DELETE, scope: PermissionScope::Global)]
#[Permission(PermissionNames::PERMISSIONS_CREATE, scope: PermissionScope::Global)]
#[Permission(PermissionNames::PERMISSIONS_EDIT, scope: PermissionScope::Global)]
#[Permission(PermissionNames::PERMISSIONS_DELETE, scope: PermissionScope::Global)]
#[Permission(PermissionNames::ORGANIZATIONS_DELETE, scope: PermissionScope::Global)]
#[Permission(PermissionNames::COUNTRIES_CREATE, scope: PermissionScope::Global)]
#[Permission(PermissionNames::CURRENCIES_CREATE, scope: PermissionScope::Global)]
#[Permission(PermissionNames::UNITS_OF_MEASUREMENT_CREATE, scope: PermissionScope::Global)]
#[Permission(PermissionNames::UNIT_OF_MEASUREMENT_TYPES_CREATE, scope: PermissionScope::Global)]
#[PermissionGroup('backups', 'database', scope: PermissionScope::Global)]
#[Permission(PermissionNames::BACKUPS_VIEW, scope: PermissionScope::Global)]
#[Permission(PermissionNames::BACKUPS_CREATE, scope: PermissionScope::Global)]
#[Permission(PermissionNames::BACKUPS_RESTORE, scope: PermissionScope::Global)]
#[Permission(PermissionNames::BACKUPS_DELETE, scope: PermissionScope::Global)]
final class GlobalPermissions {}
