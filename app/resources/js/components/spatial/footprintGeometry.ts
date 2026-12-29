import type {
    FootprintVertex,
    SceneBox,
    SpatialFootprint,
    SpatialSurface,
} from '@/types/spatial';

export function rectangleFootprint(): SpatialFootprint {
    return [
        { x: 0, z: 0 },
        { x: 10000, z: 0 },
        { x: 10000, z: 10000 },
        { x: 0, z: 10000 },
    ];
}
const cross = (a: FootprintVertex, b: FootprintVertex, c: FootprintVertex) =>
    (b.x - a.x) * (c.z - a.z) - (b.z - a.z) * (c.x - a.x);
const between = (a: FootprintVertex, b: FootprintVertex, p: FootprintVertex) =>
    p.x >= Math.min(a.x, b.x) - 0.0001 &&
    p.x <= Math.max(a.x, b.x) + 0.0001 &&
    p.z >= Math.min(a.z, b.z) - 0.0001 &&
    p.z <= Math.max(a.z, b.z) + 0.0001;
const onEdge = (a: FootprintVertex, b: FootprintVertex, p: FootprintVertex) =>
    Math.abs(cross(a, b, p)) < 0.0001 && between(a, b, p);
function intersects(
    a: FootprintVertex,
    b: FootprintVertex,
    c: FootprintVertex,
    d: FootprintVertex,
): boolean {
    return (
        onEdge(a, b, c) ||
        onEdge(a, b, d) ||
        onEdge(c, d, a) ||
        onEdge(c, d, b) ||
        (cross(a, b, c) * cross(a, b, d) < 0 &&
            cross(c, d, a) * cross(c, d, b) < 0)
    );
}
export function validFootprint(points: SpatialFootprint): boolean {
    if (
        points.length < 3 ||
        points.length > 32 ||
        points.some(
            (p) =>
                !Number.isInteger(p.x) ||
                !Number.isInteger(p.z) ||
                p.x < 0 ||
                p.x > 10000 ||
                p.z < 0 ||
                p.z > 10000,
        ) ||
        new Set(points.map((p) => p.x + ':' + p.z)).size !== points.length
    )
        return false;
    let area = 0;
    for (let i = 0; i < points.length; i++) {
        const a = points[i],
            b = points[(i + 1) % points.length],
            c = points[(i + 2) % points.length];
        area += a.x * b.z - b.x * a.z;
        if (
            cross(a, b, c) === 0 &&
            (a.x - b.x) * (c.x - b.x) + (a.z - b.z) * (c.z - b.z) > 0
        )
            return false;
        for (let j = i + 2; j < points.length; j++) {
            if (i === 0 && j === points.length - 1) continue;
            if (intersects(a, b, points[j], points[(j + 1) % points.length]))
                return false;
        }
    }
    return area !== 0;
}
export function worldFootprint(surface: SpatialSurface): SpatialFootprint {
    return (surface.footprint ?? rectangleFootprint()).map((p) => ({
        x: surface.x + (p.x * surface.width) / 10000,
        z: surface.z + (p.z * surface.depth) / 10000,
    }));
}
function containsPoint(
    polygon: SpatialFootprint,
    point: FootprintVertex,
): boolean {
    let inside = false;
    for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
        const a = polygon[i],
            b = polygon[j];
        if (onEdge(a, b, point)) return true;
        if (
            a.z > point.z !== b.z > point.z &&
            point.x < ((b.x - a.x) * (point.z - a.z)) / (b.z - a.z) + a.x
        )
            inside = !inside;
    }
    return inside;
}
/** A concave notch can cut through a rectangle even when all four corners fit. */
export function fitsFootprint(
    surface: SpatialSurface,
    box: Pick<SceneBox, 'x' | 'z' | 'width' | 'depth'>,
): boolean {
    if (!surface.footprint) return true;
    const points = worldFootprint(surface);
    const x2 = box.x + box.width,
        z2 = box.z + box.depth;
    const corners = [
        { x: box.x, z: box.z },
        { x: x2, z: box.z },
        { x: x2, z: z2 },
        { x: box.x, z: z2 },
    ];
    if (!corners.every((c) => containsPoint(points, c))) return false;
    const e = 0.0001;
    if (
        points.some(
            (p) =>
                p.x > box.x + e &&
                p.x < x2 - e &&
                p.z > box.z + e &&
                p.z < z2 - e,
        )
    )
        return false;
    for (let i = 0; i < points.length; i++) {
        const a = points[i],
            b = points[(i + 1) % points.length];
        for (let j = 0; j < 4; j++) {
            const c = corners[j],
                d = corners[(j + 1) % 4];
            if (
                cross(a, b, c) * cross(a, b, d) < -e &&
                cross(c, d, a) * cross(c, d, b) < -e
            )
                return false;
        }
        // An edge between opposite perimeter points may bisect the rectangle
        // without a strict crossing at a corner.
        const middle = { x: (a.x + b.x) / 2, z: (a.z + b.z) / 2 };
        if (
            middle.x > box.x + e &&
            middle.x < x2 - e &&
            middle.z > box.z + e &&
            middle.z < z2 - e
        )
            return false;
    }
    return true;
}
