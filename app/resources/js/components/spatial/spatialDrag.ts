import type {
    Point,
    SceneBox,
    SpatialSurface,
    SpatialView,
} from '@/types/spatial';
import { project, type ScreenPoint } from './sceneProjection';
import type { SpatialCamera } from './spatialCamera';

export type SpatialDragAxis = 'xz' | 'x' | 'y' | 'z';
export type SpatialDragPosition = { x: number; z: number; yMm?: number };

const clamp = (value: number, max: number) => Math.max(0, Math.min(max, value));
const basis = (value: number, travel: number) =>
    travel > 0 ? Math.round(clamp(value / travel, 1) * 10000) : 0;

/** Convert SVG-space displacement to world-space displacement at a fixed camera.
 * A single axis uses orthogonal projection; XZ uses the shelf plane inverse.
 */
export function dragDelta(
    delta: ScreenPoint,
    camera: SpatialCamera,
    axis: SpatialDragAxis,
    view: SpatialView,
): Point {
    if (view === 'top') return { x: delta.x, y: 0, z: delta.y };
    const { angle, elevation } = camera;
    const x = project({ x: 1, y: 0, z: 0 }, view, angle, elevation);
    const y = project({ x: 0, y: 1, z: 0 }, view, angle, elevation);
    const z = project({ x: 0, y: 0, z: 1 }, view, angle, elevation);
    if (axis !== 'xz') {
        const vector = { x, y, z }[axis];
        const length = vector.x ** 2 + vector.y ** 2;
        const distance =
            length > 0.0025
                ? (delta.x * vector.x + delta.y * vector.y) / length
                : 0;
        return { x: 0, y: 0, z: 0, [axis]: distance };
    }
    const determinant = x.x * z.y - x.y * z.x;
    // At an edge-on view depth is not observable. Move along the visible
    // horizontal direction rather than amplifying a tiny vertical movement.
    if (Math.abs(determinant) < 0.05)
        return { x: delta.x * x.x, y: 0, z: delta.x * z.x };
    return {
        x: (delta.x * z.y - delta.y * z.x) / determinant,
        y: 0,
        z: (x.x * delta.y - x.y * delta.x) / determinant,
    };
}

export function dragPosition(
    box: SceneBox,
    surface: SpatialSurface,
    delta: Point,
    moveHeight: boolean,
): SpatialDragPosition {
    const position: SpatialDragPosition = {
        x: basis(box.x - surface.x + delta.x, surface.width - box.width),
        z: basis(box.z - surface.z + delta.z, surface.depth - box.depth),
    };
    if (moveHeight)
        position.yMm = Math.round(
            clamp(
                box.y - surface.y + delta.y,
                Math.max(0, Math.min(10000, surface.height - box.height)),
            ),
        );
    return position;
}
