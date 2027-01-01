<?php

namespace App\Services\Catalog;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionSet;
use App\Models\User;
use App\Services\Workspace\OrganizationContext;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class CatalogAccess
{
    public function __construct(private OrganizationContext $context) {}

    /** @return array{Organization, PermissionSet} */
    public function resolve(Request $request, CatalogKind $kind, string $action = 'view'): array
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $id = $request->route('organization');
        $org = $id === null
            ? $this->context->current($request, $this->context->memberships($user))
            : $user->organizations()->whereKey($id)->first();
        abort_unless($org instanceof Organization, $id === null ? 403 : 404);
        $permissions = $user->organizationPermissionSet($org);
        abort_unless(OrganizationAccessRequirements::allows($permissions, $kind->domain(), $action), 403);
        if ($action !== 'view' && $request->has('organization_id')) {
            $data = $request->validate(['organization_id' => ['required', new ShortflakeId]]);
            abort_unless((int) $data['organization_id'] === $org->id, 409);
        }

        return [$org, $permissions];
    }
}
