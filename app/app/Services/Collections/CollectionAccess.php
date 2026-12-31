<?php

namespace App\Services\Collections;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Services\Locations\LocationAccess;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class CollectionAccess
{
    public function __construct(private LocationAccess $locations) {}

    /** @return array{Organization,PermissionSet} */
    public function resolve(Request $request, ?int $id, string $action = 'view', bool $items = false): array
    {
        $org = $this->locations->resolveOrganization($request, $id);
        $permissions = $request->user()->organizationPermissionSet($org);
        abort_unless(OrganizationAccessRequirements::allows($permissions, 'collections', $action), 403);
        abort_if($items && ! $permissions->allows(PermissionNames::ITEMS_VIEW), 403);
        if ($action !== 'view' && $request->has('organization_id')) {
            $input = $request->validate(['organization_id' => ['required', new ShortflakeId]]);
            abort_unless((int) $input['organization_id'] === $org->id, 409);
        }

        return [$org, $permissions];
    }

    /** @return array<string,bool> */
    public static function capabilities(PermissionSet $permissions): array
    {
        $items = $permissions->allows(PermissionNames::ITEMS_VIEW);
        $edit = $permissions->allows(PermissionNames::COLLECTIONS_EDIT);

        return ['canCreate' => $permissions->allows(PermissionNames::COLLECTIONS_CREATE), 'canEdit' => $edit,
            'canDelete' => $permissions->allows(PermissionNames::COLLECTIONS_DELETE), 'canViewItems' => $items, 'canManageItems' => $items && $edit];
    }
}
