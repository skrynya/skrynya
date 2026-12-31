<?php

namespace App\Services\Rooms;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionSet;
use App\Models\Room\Room;
use App\Models\User;
use App\Services\Locations\LocationAccess;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class RoomAccess
{
    public function __construct(private LocationAccess $locations) {}

    public function resolve(Request $request, ?int $organization = null, string $action = 'view'): Organization
    {
        $target = $this->locations->resolveOrganization($request, $organization);
        if ($action !== 'view' && $request->has('organization_id')) {
            $data = $request->validate(['organization_id' => ['required', new ShortflakeId]]);
            abort_unless((int) $data['organization_id'] === $target->id, 409);
        }
        $this->authorize($request->user(), $target, $action);

        return $target;
    }

    /** @return array{Room, PermissionSet} */
    public function resolveByUrl(Request $request, string $url): array
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        // Filter by membership in SQL, not by the active workspace or a supplied organization.
        // A known slug outside the user's memberships is indistinguishable from a missing room.
        $room = Room::query()->where('url', $url)
            ->whereIn('organization_id', $user->organizations()->select('organizations.id')->getQuery())
            ->with('organization:id')->firstOrFail();
        $organization = $room->getRelation('organization');
        abort_unless($organization instanceof Organization, 404);

        return [$room, $this->authorize($user, $organization)];
    }

    private function authorize(User $user, Organization $organization, string $action = 'view'): PermissionSet
    {
        $permissions = $user->organizationPermissionSet($organization);
        abort_unless(OrganizationAccessRequirements::allows($permissions, 'rooms', $action), 403);

        return $permissions;
    }
}
