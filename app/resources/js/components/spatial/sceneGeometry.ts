import { fitsFootprint, worldFootprint } from './footprintGeometry';
import type {
    SceneBox,
    Size,
    SpatialObject,
    SpatialPose,
    SpatialSurface,
} from '@/types/spatial';

const positive = (value: number | null | undefined): value is number =>
    typeof value === 'number' && Number.isFinite(value) && value > 0;
export const known = positive;
export function sizeWithFallback(
    dimension: {
        width: number | null;
        height: number | null;
        depth: number | null;
    },
    fallback: Size,
): Size {
    return {
        width: positive(dimension.width) ? dimension.width : fallback.width,
        height: positive(dimension.height) ? dimension.height : fallback.height,
        depth: positive(dimension.depth) ? dimension.depth : fallback.depth,
    };
}
export function orientedSize(size: Size, yaw: number, pitch: number): Size {
    const pitched =
        pitch % 180 === 90
            ? { width: size.width, height: size.depth, depth: size.height }
            : size;
    return yaw % 180 === 90
        ? { width: pitched.depth, height: pitched.height, depth: pitched.width }
        : pitched;
}
export function defaultPose(): SpatialPose {
    return {
        x: null,
        z: null,
        yaw: 0,
        pitch: 0,
        yMm: 0,
        generation: null,
        revision: null,
    };
}
export function objectSize(
    object: SpatialObject,
    surface: SpatialSurface,
    pose: SpatialPose,
): Size {
    const fallback = Math.max(
        1,
        Math.min(surface.width, surface.depth, surface.height) / 5,
    );
    return orientedSize(
        sizeWithFallback(object.dimension, {
            width: fallback,
            height: fallback,
            depth: fallback,
        }),
        pose.yaw ?? 0,
        pose.pitch,
    );
}
/** Coordinates are basis points over the available travel, not screen pixels.
 * Missing positions are packed in deterministic rows on the actual surface. */
export function placeObjects(
    surface: SpatialSurface,
    overrides: Record<string, SpatialPose> = {},
): SceneBox[] {
    const boxes: SceneBox[] = [];
    const objects = surface.objects
        .filter((object) => object.included)
        .map((object) => ({
            object,
            pose: overrides[object.key] ?? object.pose ?? defaultPose(),
        }));
    // Place saved poses first so automatic placement never occupies a pinned object's
    // footprint when a free rectangle is available. Preserve deterministic input order.
    const sorted = [...objects].sort(
        (a, b) =>
            Number(b.pose.x !== null && b.pose.z !== null) -
            Number(a.pose.x !== null && a.pose.z !== null),
    );
    for (const { object, pose } of sorted) {
        const size = objectSize(object, surface, pose);
        const travelX = Math.max(0, surface.width - size.width),
            travelZ = Math.max(0, surface.depth - size.depth);
        let x: number, z: number;
        if (pose.x !== null && pose.z !== null) {
            x = (travelX * pose.x) / 10000;
            z = (travelZ * pose.z) / 10000;
        } else {
            const outline = surface.footprint ? worldFootprint(surface) : [];
            const xs = [
                0,
                ...boxes.map((b) => b.x - surface.x + b.width),
                ...outline.flatMap((point) => [
                    point.x - surface.x,
                    point.x - surface.x - size.width,
                ]),
            ]
                .filter((v) => v >= 0 && v <= travelX + 0.001)
                .sort((a, b) => a - b);
            const zs = [
                0,
                ...boxes.map((b) => b.z - surface.z + b.depth),
                ...outline.flatMap((point) => [
                    point.z - surface.z,
                    point.z - surface.z - size.depth,
                ]),
            ]
                .filter((v) => v >= 0 && v <= travelZ + 0.001)
                .sort((a, b) => a - b);
            const overlaps = (px: number, pz: number) =>
                boxes.some(
                    (b) =>
                        px + surface.x < b.x + b.width - 0.001 &&
                        px + surface.x + size.width > b.x + 0.001 &&
                        pz + surface.z < b.z + b.depth - 0.001 &&
                        pz + surface.z + size.depth > b.z + 0.001,
                );
            let found: { x: number; z: number } | undefined;
            // Bound candidate enumeration on large imported shelves. If no space is
            // found, show overflow rather than scaling or silently overlapping stock.
            outer: for (const pz of zs.slice(0, 256))
                for (const px of xs.slice(0, 256))
                    if (
                        !overlaps(px, pz) &&
                        fitsFootprint(surface, {
                            x: surface.x + px,
                            z: surface.z + pz,
                            width: size.width,
                            depth: size.depth,
                        })
                    ) {
                        found = { x: px, z: pz };
                        break outer;
                    }
            x = found?.x ?? 0;
            z =
                found?.z ??
                Math.max(
                    surface.depth,
                    ...boxes.map((b) => b.z - surface.z + b.depth),
                );
        }
        boxes.push({
            ...size,
            x: surface.x + x,
            y: surface.y + pose.yMm,
            z: surface.z + z,
            key: object.key,
            kind: 'object',
            label: object.name,
            image: object.image,
            object,
            surfaceKey: surface.key,
            schematic:
                !known(object.dimension.width) ||
                !known(object.dimension.height) ||
                !known(object.dimension.depth),
        });
    }
    return boxes;
}
export function objectExceedsSurface(
    box: SceneBox,
    surface: SpatialSurface,
): boolean {
    const epsilon = 0.001;
    return (
        !fitsFootprint(surface, box) ||
        box.x + box.width > surface.x + surface.width + epsilon ||
        box.y + box.height > surface.y + surface.height + epsilon ||
        box.z + box.depth > surface.z + surface.depth + epsilon
    );
}
