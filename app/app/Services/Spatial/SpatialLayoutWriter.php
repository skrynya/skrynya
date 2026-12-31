<?php

namespace App\Services\Spatial;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Models\User;
use App\Services\Equipment\EquipmentAccess;
use App\Services\Equipment\EquipmentStructure;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

/** Shared web/mobile transaction, authorization and actual surface resolution. */
final readonly class SpatialLayoutWriter
{
    public function __construct(private SpatialPoseWriter $poses) {}

    /** @param array<string,mixed> $input */
    public function room(Organization $org, User $actor, int $id, array $input): Room
    {
        return $this->transaction($org, $actor, 'rooms', 'edit', function (PermissionSet $permissions) use ($org, $id, $input): Room {
            $row = Room::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            self::requireDimensions($row);
            $this->poses->save($org, $permissions, $row, $input);

            return $row;
        });
    }

    /** @param array<string,mixed> $input */
    public function container(Organization $org, User $actor, int $id, array $input): Container
    {
        return $this->transaction($org, $actor, 'containers', 'edit', function (PermissionSet $permissions) use ($org, $id, $input): Container {
            $row = Container::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            self::requireDimensions($row);
            $this->poses->save($org, $permissions, $row, $input);

            return $row;
        });
    }

    /**
     * @param  array<string,mixed>  $input
     * @return array{Equipment, ?Shelf}
     */
    public function equipment(Organization $org, User $actor, int $id, array $input, ?int $shelfId = null, ?int $sectionId = null): array
    {
        return $this->transaction($org, $actor, 'equipments', 'layout-edit', function (PermissionSet $permissions) use ($org, $id, $input, $shelfId, $sectionId): array {
            $equipment = EquipmentAccess::find($org, $id, true);
            $shelf = null;
            if ($shelfId !== null) {
                abort_unless($permissions->allows(PermissionNames::SHELFS_VIEW), 403);
                $shelf = EquipmentStructure::shelfForEquipment($equipment, $shelfId, lock: true, sectionId: $sectionId);
            }
            $this->poses->save($org, $permissions, $shelf ?? $equipment, $input);

            return [$equipment, $shelf];
        });
    }

    public static function requireDimensions(Container|Room $row): void
    {
        if (SpatialDimensions::complete($row->dimension) === null) {
            throw ValidationException::withMessages(['layout' => __($row instanceof Room ? 'room.layout_requires_dimensions' : 'container.layout_requires_dimensions')]);
        }
    }

    /** @template T
     * @param  Closure(PermissionSet): T  $write
     * @return T
     */
    private function transaction(Organization $org, User $actor, string $domain, string $action, Closure $write): mixed
    {
        return DB::transaction(function () use ($org, $actor, $domain, $action, $write) {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->organizations()->whereKey($org->id)->exists(), 404);
            $permissions = $actor->organizationPermissionSet($org);
            abort_unless(OrganizationAccessRequirements::allows($permissions, $domain, $action), 403);

            return $write($permissions);
        });
    }
}
