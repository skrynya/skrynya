<?php

namespace App\Services\Stickers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Services\Locations\LocationAccess;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class StickerAccess
{
    public function __construct(private LocationAccess $access) {}

    /** @return array{Organization, PermissionSet} */
    public function resolve(Request $request, ?int $organization, bool $templates = false): array
    {
        $org = $this->access->resolveOrganization($request, $organization);
        $permissions = $request->user()->organizationPermissionSet($org);
        abort_unless($templates ? $permissions->allows(PermissionNames::PRINT_TEMPLATES_VIEW) : StickerTypes::visible($permissions) !== [], 403);
        abort_if($request->has('organization_id') && (string) $request->input('organization_id') !== (string) $org->id, 409);

        return [$org, $permissions];
    }
}
