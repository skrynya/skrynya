<?php

namespace App\Services\Organizations;

use App\Authorization\AccessDirectory;
use App\Authorization\AccessScope;
use App\Authorization\PermissionNames;
use App\Enums\Organizations\OrganizationTab;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class OrganizationPage
{
    public function __construct(private OrganizationDetails $details, private AccessDirectory $accessDirectory) {}

    /** @return array<string, mixed> */
    public function read(Organization $organization, User $viewer, OrganizationTab $tab, string $search): array
    {
        $scope = new AccessScope($viewer, $organization);
        $canManageAccess = $scope->can(PermissionNames::ROLES_VIEW);
        $kind = $tab->accessKind();
        abort_if($kind !== null && ! $canManageAccess, 403);

        $access = $kind === null ? null : $this->accessDirectory->read($scope, $kind, $search, withPresentation: true);
        $gate = Gate::forUser($viewer);

        return [
            'tab' => $tab->value,
            'access' => $access,
            'accessCounts' => $canManageAccess ? ($access['counts'] ?? $this->accessDirectory->counts($scope)) : [],
            'canManageAccess' => $canManageAccess,
            'canViewDirectory' => $gate->allows('viewAny', Organization::class),
            ...$this->details->read($organization, $viewer, includeLocations: $kind === null),
            'canEdit' => $gate->allows('update', $organization),
        ];
    }
}
