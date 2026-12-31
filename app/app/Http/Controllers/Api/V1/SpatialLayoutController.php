<?php

namespace App\Http\Controllers\Api\V1;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Http\Requests\Api\SpatialPositionRequest;
use App\Http\Resources\Api\V1\SpatialLayoutResource;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Services\Containers\ContainerAccess;
use App\Services\Equipment\CabinetAppearance;
use App\Services\Equipment\EquipmentAccess;
use App\Services\Equipment\EquipmentScene;
use App\Services\Equipment\EquipmentStructure;
use App\Services\Inventory\InventoryMedia;
use App\Services\Rooms\RoomAccess;
use App\Services\Spatial\SpatialEnclosureReader;
use App\Services\Spatial\SpatialLayoutWriter;
use App\Services\Spatial\SpatialPoseWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class SpatialLayoutController
{
    public function __construct(
        private ContainerAccess $containers,
        private RoomAccess $rooms,
        private EquipmentAccess $equipment,
        private SpatialEnclosureReader $enclosures,
        private EquipmentScene $scenes,
        private SpatialLayoutWriter $writer,
        private InventoryMedia $media,
    ) {}

    public function room(Request $request, int $organization, int $room): JsonResponse
    {
        $org = $this->rooms->resolve($request, $organization);
        $row = Room::query()->forOrganization($org)->findOrFail($room);

        return $this->enclosureResponse($row, $request->user()->organizationPermissionSet($org));
    }

    public function container(Request $request, int $organization, int $container): JsonResponse
    {
        [$org, $permissions] = $this->containers->resolve($request);

        return $this->enclosureResponse(Container::query()->forOrganization($org)->findOrFail($container), $permissions);
    }

    public function equipment(Request $request, int $organization, int $equipment): JsonResponse
    {
        [$org, $permissions] = $this->equipment->resolve($request, $organization);

        return $this->equipmentResponse(EquipmentAccess::find($org, $equipment), $permissions);
    }

    public function shelf(Request $request, int $organization, int $equipment, int $shelf): JsonResponse
    {
        [$org, $permissions] = $this->equipment->resolve($request, $organization);
        abort_unless($permissions->allows(PermissionNames::SHELFS_VIEW), 403);
        $row = EquipmentAccess::find($org, $equipment);

        return $this->shelfResponse($row, EquipmentStructure::shelfForEquipment($row, $shelf), $permissions);
    }

    public function updateRoom(SpatialPositionRequest $request, int $organization, int $room): JsonResponse
    {
        $org = $this->rooms->resolve($request, $organization, 'edit');
        $row = $this->writer->room($org, $request->user(), $room, $request->poseInput());

        return $this->enclosureResponse($row, $request->user()->organizationPermissionSet($org));
    }

    public function updateContainer(SpatialPositionRequest $request, int $organization, int $container): JsonResponse
    {
        [$org] = $this->containers->resolve($request, 'edit');
        $row = $this->writer->container($org, $request->user(), $container, $request->poseInput());

        return $this->enclosureResponse($row, $request->user()->organizationPermissionSet($org));
    }

    public function updateEquipment(SpatialPositionRequest $request, int $organization, int $equipment): JsonResponse
    {
        [$org] = $this->equipment->resolve($request, $organization, 'layout-edit');
        [$row] = $this->writer->equipment($org, $request->user(), $equipment, $request->poseInput());

        return $this->equipmentResponse($row, $request->user()->organizationPermissionSet($org));
    }

    public function updateShelf(SpatialPositionRequest $request, int $organization, int $equipment, int $shelf): JsonResponse
    {
        [$org] = $this->equipment->resolve($request, $organization, 'layout-edit');
        [$row, $shelfRow] = $this->writer->equipment($org, $request->user(), $equipment, $request->poseInput(), shelfId: $shelf);
        abort_unless($shelfRow instanceof Shelf, 404);

        return $this->shelfResponse($row, $shelfRow, $request->user()->organizationPermissionSet($org));
    }

    public function image(Request $request, int $organization, int $equipment, string $field): StreamedResponse
    {
        [$org] = $this->equipment->resolve($request, $organization);

        return $this->media->response(EquipmentAccess::find($org, $equipment), $field);
    }

    private function enclosureResponse(Container|Room $row, PermissionSet $permissions): JsonResponse
    {
        $domain = $row instanceof Room ? 'rooms' : 'containers';
        abort_unless(OrganizationAccessRequirements::allows($permissions, $domain), 403);
        $scene = $this->enclosures->read($row, $permissions, api: true);
        if ($scene === null) {
            throw ValidationException::withMessages(['layout' => __($row instanceof Room ? 'room.layout_requires_dimensions' : 'container.layout_requires_dimensions')]);
        }
        $canEdit = OrganizationAccessRequirements::allows($permissions, $domain, 'edit');

        return $this->response(SpatialLayoutResource::enclosure($row, $scene, $canEdit), $scene['epoch'], $canEdit);
    }

    private function equipmentResponse(Equipment $row, PermissionSet $permissions): JsonResponse
    {
        abort_unless(OrganizationAccessRequirements::allows($permissions, 'equipments'), 403);
        $scene = $this->scenes->read($row, $permissions, withContents: true, api: true);
        $canEdit = OrganizationAccessRequirements::allows($permissions, 'equipments', 'layout-edit');

        return $this->response(SpatialLayoutResource::equipment($row, $scene, $canEdit), $scene['epoch'], $canEdit);
    }

    private function shelfResponse(Equipment $row, Shelf $shelf, PermissionSet $permissions): JsonResponse
    {
        abort_unless(OrganizationAccessRequirements::allows($permissions, 'equipments') && $permissions->allows(PermissionNames::SHELFS_VIEW), 403);
        $epoch = SpatialPoseWriter::epoch();
        $scene = $this->scenes->readShelf($shelf, $permissions, api: true);
        $canEdit = OrganizationAccessRequirements::allows($permissions, 'equipments', 'layout-edit');

        return $this->response(SpatialLayoutResource::shelf($scene, CabinetAppearance::wallColor($row), $canEdit), $epoch, $canEdit);
    }

    /** @param array<string,mixed> $data */
    private function response(array $data, string $epoch, bool $canEdit): JsonResponse
    {
        return response()->json(['data' => $data, 'epoch' => $epoch, 'capabilities' => ['canEditLayout' => $canEdit]]);
    }
}
