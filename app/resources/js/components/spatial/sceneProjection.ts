import type {
    Point,
    SceneBox,
    SpatialScene,
    SpatialView,
} from '@/types/spatial';

export type ScreenPoint = { x: number; y: number };
export function project(
    point: Point,
    view: SpatialView,
    angle = 35,
    elevation = 30,
): ScreenPoint {
    if (view === 'front') return { x: point.x, y: -point.y };
    if (view === 'top') return { x: point.x, y: point.z };
    const radians = (angle * Math.PI) / 180,
        c = Math.cos(radians),
        s = Math.sin(radians);
    const tilt = (elevation * Math.PI) / 180;
    return {
        x: point.x * c - point.z * s,
        y:
            (point.x * s + point.z * c) * Math.sin(tilt) -
            point.y * Math.cos(tilt),
    };
}
function points(b: SceneBox): Point[] {
    const { x, y, z, width: w, height: h, depth: d } = b;
    return [
        { x, y, z },
        { x: x + w, y, z },
        { x: x + w, y: y + h, z },
        { x, y: y + h, z },
        { x, y, z: z + d },
        { x: x + w, y, z: z + d },
        { x: x + w, y: y + h, z: z + d },
        { x, y: y + h, z: z + d },
    ];
}
const polygon = (vertices: ScreenPoint[], indices: number[]) =>
    indices.map((i) => `${vertices[i].x},${vertices[i].y}`).join(' ');
export function projectedScene(
    scene: SpatialScene,
    view: SpatialView,
    angle: number,
    elevation = 30,
) {
    const azimuth = (angle * Math.PI) / 180,
        tilt = (elevation * Math.PI) / 180;
    const depth = (b: SceneBox) =>
        ((b.x + b.width / 2) * Math.sin(azimuth) +
            (b.z + b.depth / 2) * Math.cos(azimuth)) *
            Math.cos(tilt) -
        (b.y + b.height / 2) * Math.sin(tilt);
    const ordered = [...scene.boxes].sort((a, b) => {
        if (view === 'front')
            return (
                b.z - a.z ||
                Number(a.kind === 'object') - Number(b.kind === 'object')
            );
        if (view === 'top')
            return (
                a.y - b.y ||
                Number(a.kind === 'object') - Number(b.kind === 'object')
            );
        // In an isolated shelf, the floorboard is always below its contents.
        // Sorting it by center depth can paint it over objects near the rear,
        // hiding the face hit targets needed for direct manipulation.
        if (Boolean(a.floorboard) !== Boolean(b.floorboard)) {
            return (
                Number(Boolean(b.floorboard)) - Number(Boolean(a.floorboard))
            );
        }
        // A continuous rear panel is behind the whole scene from the front
        // and in front of it from the rear. Center-depth ordering alone can
        // put a tall panel in front of lower shelves at a high camera tilt.
        if (
            Boolean(a.rearPanel) !== Boolean(b.rearPanel) &&
            Math.abs(Math.cos(azimuth)) > 0.001
        ) {
            return (
                (Number(Boolean(b.rearPanel)) - Number(Boolean(a.rearPanel))) *
                Math.sign(Math.cos(azimuth))
            );
        }
        return depth(b) - depth(a) || a.y - b.y;
    });
    const projected = ordered.map((box) => {
        const pts = points(box).map((p) => project(p, view, angle, elevation));
        const xs = pts.map((p) => p.x),
            ys = pts.map((p) => p.y);
        const left = Math.min(...xs),
            top = Math.min(...ys),
            width = Math.max(...xs) - left,
            height = Math.max(...ys) - top;
        const front = polygon(pts, [0, 1, 2, 3]),
            side = polygon(
                pts,
                Math.sin((angle * Math.PI) / 180) >= 0
                    ? [4, 0, 3, 7]
                    : [1, 5, 6, 2],
            ),
            topFace = polygon(pts, [3, 2, 6, 7]);
        // Project the item's photo onto the visible vertical face with an affine
        // transform; photographs preserve their aspect ratio inside the face.
        const frontVisible = Math.cos((angle * Math.PI) / 180) >= 0;
        const [origin, axisX, axisY] = frontVisible
            ? [pts[3], pts[2], pts[0]]
            : [pts[6], pts[7], pts[5]];
        const texture = `matrix(${(axisX.x - origin.x) / box.width} ${(axisX.y - origin.y) / box.width} ${(axisY.x - origin.x) / box.height} ${(axisY.y - origin.y) / box.height} ${origin.x} ${origin.y})`;
        return {
            texture,
            box,
            pts,
            left,
            top,
            width,
            height,
            front,
            side,
            topFace,
            back: polygon(pts, [4, 5, 6, 7]),
            visibleFront: Math.cos((angle * Math.PI) / 180) >= 0,
        };
    });
    if (
        view === '3d' &&
        (scene.boxes.length ||
            scene.surfaces.some((surface) => surface.footprint))
    ) {
        // Frame the same physical envelope at every angle: rotation must not
        // appear to zoom or drift merely because the silhouette changes.
        const envelope = [...scene.boxes, ...scene.surfaces];
        const minX = Math.min(...envelope.map((b) => b.x)),
            maxX = Math.max(...envelope.map((b) => b.x + b.width));
        const minY = Math.min(...envelope.map((b) => b.y)),
            maxY = Math.max(...envelope.map((b) => b.y + b.height));
        const minZ = Math.min(...envelope.map((b) => b.z)),
            maxZ = Math.max(...envelope.map((b) => b.z + b.depth));
        const center = project(
            {
                x: (minX + maxX) / 2,
                y: (minY + maxY) / 2,
                z: (minZ + maxZ) / 2,
            },
            view,
            angle,
            elevation,
        );
        const width = Math.max(1, Math.hypot(maxX - minX, maxZ - minZ)),
            height = Math.max(1, Math.hypot(width, maxY - minY));
        const padding = Math.max(width, height) * 0.06;
        return {
            rows: projected,
            viewBox: [
                center.x - width / 2 - padding,
                center.y - height / 2 - padding,
                width + 2 * padding,
                height + 2 * padding,
            ].join(' '),
        };
    }
    const outlinePoints = scene.surfaces
        .filter((surface) => surface.footprint)
        .flatMap((surface) => [
            project(
                { x: surface.x, y: surface.y, z: surface.z },
                view,
                angle,
                elevation,
            ),
            project(
                {
                    x: surface.x + surface.width,
                    y: surface.y + surface.height,
                    z: surface.z + surface.depth,
                },
                view,
                angle,
                elevation,
            ),
        ]);
    const left = Math.min(
            0,
            ...outlinePoints.map((p) => p.x),
            ...projected.map((p) => p.left),
        ),
        right = Math.max(
            1,
            ...outlinePoints.map((p) => p.x),
            ...projected.map((p) => p.left + p.width),
        );
    const top = Math.min(
            0,
            ...outlinePoints.map((p) => p.y),
            ...projected.map((p) => p.top),
        ),
        bottom = Math.max(
            1,
            ...outlinePoints.map((p) => p.y),
            ...projected.map((p) => p.top + p.height),
        );
    const padding = Math.max(right - left, bottom - top) * 0.06;
    return {
        rows: projected,
        viewBox: [
            left - padding,
            top - padding,
            right - left + 2 * padding,
            bottom - top + 2 * padding,
        ].join(' '),
    };
}

export type ProjectedBox = ReturnType<typeof projectedScene>['rows'][number];
