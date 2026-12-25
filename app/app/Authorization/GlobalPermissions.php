<?php

namespace App\Authorization;

use App\Authorization\Attributes\PermissionGroup;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

/** Temporary registry for permissions whose corresponding operations are not yet migrated. */
#[Permission('users.delete', scope: PermissionScope::Global)]
#[Permission('permissions.create', scope: PermissionScope::Global)]
#[Permission('permissions.edit', scope: PermissionScope::Global)]
#[Permission('permissions.delete', scope: PermissionScope::Global)]
#[Permission('organizations.delete', scope: PermissionScope::Global)]
#[Permission('countries.create', scope: PermissionScope::Global)]
#[Permission('currencies.create', scope: PermissionScope::Global)]
#[Permission('units_of_measurement.create', scope: PermissionScope::Global)]
#[Permission('unit_of_measurement_types.create', scope: PermissionScope::Global)]
#[PermissionGroup('backups', 'database', scope: PermissionScope::Global)]
#[Permission('backups.view', scope: PermissionScope::Global)]
#[Permission('backups.create', scope: PermissionScope::Global)]
#[Permission('backups.restore', scope: PermissionScope::Global)]
#[Permission('backups.delete', scope: PermissionScope::Global)]
#[PermissionGroup('system_info', 'info', scope: PermissionScope::Global)]
#[Permission('system_info.view', scope: PermissionScope::Global)]
final class GlobalPermissions {}
