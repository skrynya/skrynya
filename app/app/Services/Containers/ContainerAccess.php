<?php

namespace App\Services\Containers;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\User;
use App\Services\Workspace\OrganizationContext;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class ContainerAccess
{
    public function __construct(private OrganizationContext $context) {}

    /** @return array{Organization, PermissionSet} */
    public function resolve(Request $request, string $action = 'view', ?int $organizationId = null): array
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $id = $request->route('organization') ?? $organizationId;
        $org = $id === null ? $this->context->current($request, $this->context->memberships($user))
            : $user->organizations()->whereKey($id)->first();
        abort_unless($org instanceof Organization, $id === null ? 403 : 404);
        $permissions = $user->organizationPermissionSet($org);
        abort_unless(OrganizationAccessRequirements::allows($permissions, 'containers', $action), 403);
        abort_if($request->has('organization_id') && (string) $request->input('organization_id') !== (string) $org->id, 409);

        return [$org, $permissions];
    }

    public static function canDraft(PermissionSet $permissions): bool
    {
        return $permissions->allows(PermissionNames::CONTAINERS_VIEW, PermissionNames::CONTAINERS_CREATE, PermissionNames::ITEMS_VIEW, PermissionNames::ITEMS_EDIT);
    }
}
