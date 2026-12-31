<?php

namespace App\Services\Persons;

use App\Authorization\OrganizationAccessRequirements;
use App\Services\Locations\LocationAccess;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class PersonAccess
{
    public function __construct(private LocationAccess $locations) {}

    public function resolve(Request $request, ?int $id = null, string $action = 'view'): Organization
    {
        $org = $this->locations->resolveOrganization($request, $id);
        abort_unless(OrganizationAccessRequirements::allows($request->user()->organizationPermissionSet($org), 'persons', $action), 403);
        if ($action !== 'view' && $request->has('organization_id')) {
            $body = $request->validate(['organization_id' => ['required', new ShortflakeId]]);
            abort_unless((int) $body['organization_id'] === $org->id, 409);
        }

        return $org;
    }
}
