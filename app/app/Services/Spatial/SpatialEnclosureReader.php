<?php

namespace App\Services\Spatial;

use App\Authorization\PermissionSet;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Services\Rooms\RoomFootprint;
use Illuminate\Database\Eloquent\Collection;

final readonly class SpatialEnclosureReader
{
    public function __construct(private SpatialContents $contents) {}

    /**
     * Only the immediate contents are projected; each nested container has its own scene.
     *
     * @return array<array-key,mixed>|null
     */
    public function read(Container|Room $container, PermissionSet $permissions, bool $api = false): ?array
    {
        $size = SpatialDimensions::complete($container->dimension);
        if ($size === null) {
            return null;
        }

        return [
            ...$size, 'epoch' => SpatialPoseWriter::epoch(), 'key' => ($container instanceof Room ? 'room:' : 'container:').$container->id, 'label' => $container->translated_friendly_name,
            'x' => 0, 'y' => 0, 'z' => 0, 'schematic' => false,
            ...($container instanceof Room ? ['footprint' => RoomFootprint::read($container), 'shapeRevision' => RoomFootprint::revision($container)] : []),
            'objects' => $this->contents->readMany(new Collection([$container]), $permissions, $api)[$container->id] ?? [],
        ];
    }
}
