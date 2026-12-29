import { expect, it } from 'vite-plus/test';
import { spatialEnclosure } from '@/components/spatial/spatialEnclosure';
import { projectedScene } from '@/components/spatial/sceneProjection';
import type { SpatialObject, SpatialSurface } from '@/types/spatial';

const object = (
    key: string,
    kind: SpatialObject['kind'],
    width: number | null,
): SpatialObject => ({
    key,
    kind,
    name: key,
    quantity: '1',
    serial: null,
    dimension: { width, height: 100, depth: 100 },
    pose: null,
    editable: false,
    included: true,
    image: null,
    href: '#',
});
const surface: SpatialSurface = {
    key: 'container:1',
    label: 'Container',
    x: 0,
    y: 0,
    z: 0,
    width: 600,
    depth: 400,
    height: 300,
    schematic: false,
    objects: [
        object('item_container:1', 'item', 100),
        object('container:2', 'container', 200),
    ],
};
it('builds a nominal open enclosure, packs immediate contents without scaling and keeps nested identity', () => {
    const input = structuredClone(surface);
    const scene = spatialEnclosure(surface);
    expect(scene.boxes.filter((box) => box.kind !== 'object')).toHaveLength(5);
    const objects = scene.boxes.filter((box) => box.kind === 'object');
    expect(objects.map((box) => [box.key, box.width])).toEqual([
        ['item_container:1', 100],
        ['container:2', 200],
    ]);
    expect(objects[1].x).toBe(100);
    expect(scene.schematic).toBe(false);
    expect(scene.overflow).toBe(false);
    expect(surface).toEqual(input);
    for (const view of ['front', 'top', '3d'] as const)
        expect(projectedScene(scene, view, 35, 30).rows).toHaveLength(7);
});
it('marks unknown sizes and preserves true oversized geometry, including an empty container', () => {
    const empty = spatialEnclosure({ ...surface, objects: [] });
    expect(empty.boxes).toHaveLength(5);
    const scene = spatialEnclosure({
        ...surface,
        objects: [
            object('container:3', 'container', 900),
            object('item_container:2', 'item', null),
        ],
    });
    expect(scene.overflow).toBe(true);
    expect(scene.schematic).toBe(true);
    expect(scene.boxes.find((box) => box.key === 'container:3')?.width).toBe(
        900,
    );
    expect(
        scene.boxes.find((box) => box.key === 'item_container:2')?.schematic,
    ).toBe(true);
});

it('never projects available but unselected direct or nested objects, even if overflowing', () => {
    const candidate = {
        ...object('container:3', 'container', 5000),
        included: false,
    };
    const scene = spatialEnclosure({
        ...surface,
        objects: [{ ...surface.objects[0], included: false }, candidate],
    });
    expect(scene.boxes.filter((box) => box.kind === 'object')).toEqual([]);
    expect(scene.overflow).toBe(false);
    expect(scene.surfaces[0].objects).toHaveLength(2);
});
