import type { EquipmentScene } from '@/types/equipment';
import type {
    SceneBox,
    SpatialScene,
    SpatialSurface,
    SpatialPose,
} from '@/types/spatial';
import {
    objectExceedsSurface,
    placeObjects,
} from '@/components/spatial/sceneGeometry';
import { cabinetStructure } from './cabinetStructure';

function shelfWalls(
    surface: SpatialSurface,
    cabinetColor?: string | null,
): SceneBox[] {
    const board = surface.board ?? 18;
    const result: SceneBox[] = [];
    const add = (
        side: 'left' | 'right' | 'top',
        geometry: Pick<
            SceneBox,
            'x' | 'y' | 'z' | 'width' | 'height' | 'depth'
        >,
    ) => {
        const wall = surface.walls?.[side];
        if (wall?.enabled)
            result.push({
                ...geometry,
                key: surface.key + ':wall:' + side,
                kind: 'wall',
                label: surface.label,
                color: wall.color ?? cabinetColor ?? undefined,
                schematic: surface.schematic,
            });
    };
    add('left', {
        x: surface.x,
        y: surface.y,
        z: surface.z,
        width: Math.min(board, surface.width),
        height: surface.height,
        depth: surface.depth,
    });
    add('right', {
        x: surface.x + Math.max(0, surface.width - board),
        y: surface.y,
        z: surface.z,
        width: Math.min(board, surface.width),
        height: surface.height,
        depth: surface.depth,
    });
    add('top', {
        x: surface.x,
        y: surface.y + Math.max(0, surface.height - board),
        z: surface.z,
        width: surface.width,
        height: Math.min(board, surface.height),
        depth: surface.depth,
    });
    return result;
}
export function cabinetScene(
    input: EquipmentScene,
    directLabel: string,
    overrides: Record<string, SpatialPose> = {},
    focus?: string,
): SpatialScene {
    const structure = cabinetStructure(input);
    const { boxes, surfaces, board, outerWidth, outerHeight, innerDepth } =
        structure;
    let { overflow, schematic } = structure;
    // Direct placements are a separate surface, not duplicated on every shelf.
    const direct: SpatialSurface = {
        key: 'equipment',
        label: directLabel,
        x: board,
        y: board,
        z: 0,
        width: Math.max(1, outerWidth - 2 * board),
        height: Math.max(1, outerHeight - 2 * board),
        depth: innerDepth,
        objects: input.objects,
        schematic,
    };
    if (input.objects.length || !surfaces.length) surfaces.unshift(direct);
    const selected = focus ? surfaces.find((s) => s.key === focus) : undefined;
    if (selected) {
        const local = { ...selected, x: 0, y: 0, z: 0 };
        const objects = placeObjects(local, overrides);
        const thickness = Math.min(local.board ?? board, local.height);
        return {
            boxes: [
                {
                    ...local,
                    height: thickness,
                    y: -thickness,
                    key: 'focused-boundary',
                    label: local.label,
                    kind: 'surface',
                    floorboard: true,
                },
                ...shelfWalls(local, input.wallColor),
                ...objects,
            ],
            surfaces: [local],
            schematic: local.schematic || objects.some((b) => b.schematic),
            overflow: objects.some((b) => objectExceedsSurface(b, local)),
        };
    }
    for (const surface of surfaces) {
        const objects = placeObjects(surface, overrides);
        schematic ||= objects.some((b) => b.schematic);
        overflow ||= objects.some((b) => objectExceedsSurface(b, surface));
        boxes.push(...shelfWalls(surface, input.wallColor), ...objects);
    }
    return { boxes, surfaces, schematic, overflow };
}
