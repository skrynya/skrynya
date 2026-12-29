<?php

namespace App\Http\Controllers\Room;

use App\Models\Room\Room;
use App\Services\Rooms\RoomAccess;
use App\Services\Rooms\RoomFootprint;
use App\Services\Spatial\SpatialDimensions;
use App\Services\Spatial\SpatialPoseWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class RoomLayoutController
{
    public function __construct(private RoomAccess $access, private SpatialPoseWriter $writer) {}

    public function update(Request $request, int $organization, int $room): RedirectResponse
    {
        $org = $this->access->resolve($request, $organization, 'edit');
        $permissions = $request->user()->organizationPermissionSet($org);
        DB::transaction(function () use ($request, $org, $permissions, $room): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = Room::query()->forOrganization($org)->lockForUpdate()->findOrFail($room);
            if (SpatialDimensions::complete($row->dimension) === null) {
                throw ValidationException::withMessages(['layout' => __('room.layout_requires_dimensions')]);
            }
            $this->writer->save($org, $permissions, $row, $request->all());
        });

        return to_route('rooms.show', ['organization' => $organization, 'room' => $room, 'section' => 'layout']);
    }

    public function shape(Request $request, int $organization, int $room): RedirectResponse
    {
        $org = $this->access->resolve($request, $organization, 'edit');
        $data = $request->validate([
            'epoch' => ['required', 'string', 'max:64'],
            'revision' => ['required', 'string', 'size:64'],
            'footprint' => ['present', 'nullable', 'array', 'list', 'min:3', 'max:32'],
            'footprint.*' => ['required', 'array:x,z'],
            'footprint.*.x' => ['required', 'integer', 'between:0,10000'],
            'footprint.*.z' => ['required', 'integer', 'between:0,10000'],
        ]);
        DB::transaction(function () use ($org, $room, $data): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = Room::query()->forOrganization($org)->lockForUpdate()->findOrFail($room);
            if (SpatialDimensions::complete($row->dimension) === null) {
                throw ValidationException::withMessages(['layout' => __('room.layout_requires_dimensions')]);
            }
            if ($data['epoch'] !== SpatialPoseWriter::epoch() || ! hash_equals(RoomFootprint::revision($row), $data['revision'])) {
                throw ValidationException::withMessages(['footprint' => __('equipment.layout_conflict')]);
            }
            $points = $data['footprint'] === null ? null : array_map(fn ($point) => ['x' => (int) $point['x'], 'z' => (int) $point['z']], $data['footprint']);
            RoomFootprint::save($row, $points);
        });

        return to_route('rooms.show', ['organization' => $organization, 'room' => $room, 'section' => 'layout']);
    }
}
