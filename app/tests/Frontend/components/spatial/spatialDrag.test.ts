import { describe, expect, it } from 'vitest';
import { dragDelta, dragPosition } from '@/components/spatial/spatialDrag';
import { project, projectedScene } from '@/components/spatial/sceneProjection';
import type { SceneBox, SpatialSurface } from '@/types/spatial';

const surface: SpatialSurface = {
    key: 'shelf:1',
    label: 'Shelf',
    x: 10,
    y: 20,
    z: 30,
    width: 500,
    height: 300,
    depth: 400,
    schematic: false,
    objects: [],
};
const box: SceneBox = {
    key: 'item:1',
    label: 'Item',
    kind: 'object',
    x: 110,
    y: 40,
    z: 130,
    width: 100,
    height: 100,
    depth: 100,
};

describe('spatial dragging', () => {
    it('inverts the projection on the shelf plane even from the rear or sides', () => {
        for (const angle of [0, 35, 90, 135, 180, 270, 315]) {
            for (const elevation of [15, 30, 75]) {
                const delta = project(
                    { x: 60, y: 0, z: -35 },
                    '3d',
                    angle,
                    elevation,
                );
                const world = dragDelta(
                    delta,
                    { angle, elevation },
                    'xz',
                    '3d',
                );
                expect(world.x).toBeCloseTo(60);
                expect(world.z).toBeCloseTo(-35);
                expect(world.y).toBe(0);
            }
        }
    });
    it('constrains motion to the selected physical axis', () => {
        for (const axis of ['x', 'y', 'z'] as const) {
            const original = { x: 0, y: 0, z: 0, [axis]: 50 };
            const delta = project(original, '3d', 125, 45);
            const world = dragDelta(
                delta,
                { angle: 125, elevation: 45 },
                axis,
                '3d',
            );
            for (const coordinate of ['x', 'y', 'z'] as const)
                expect(world[coordinate]).toBeCloseTo(original[coordinate]);
        }
    });
    it('does not amplify unobservable motion when looking along an axis', () => {
        expect(
            dragDelta({ x: 20, y: 80 }, { angle: 0, elevation: 0 }, 'xz', '3d'),
        ).toEqual({ x: 20, y: 0, z: 0 });
        expect(
            dragDelta({ x: 20, y: 80 }, { angle: 0, elevation: 0 }, 'z', '3d')
                .z,
        ).toBe(0);
    });
    it('preserves the original top-view movement independent of orbit', () => {
        expect(
            dragDelta(
                { x: 30, y: -40 },
                { angle: 200, elevation: 75 },
                'xz',
                'top',
            ),
        ).toEqual({ x: 30, y: 0, z: -40 });
    });
    it('computes bounded basis points and only updates height on a vertical drag', () => {
        expect(
            dragPosition(box, surface, { x: 80, y: 60, z: -40 }, false),
        ).toEqual({ x: 4500, z: 2000 });
        expect(
            dragPosition(box, surface, { x: 0, y: 100, z: 0 }, true),
        ).toEqual({ x: 2500, z: 3333, yMm: 120 });
        expect(
            dragPosition(box, surface, { x: -500, y: 500, z: 500 }, true),
        ).toEqual({ x: 0, z: 10000, yMm: 200 });
        expect(
            dragPosition(box, surface, { x: 0, y: -999, z: 0 }, true).yMm,
        ).toBe(0);
    });
    it('keeps the focused shelf frame fixed as a fitting object moves and paints the board below it', () => {
        const board: SceneBox = {
            ...surface,
            key: 'board',
            kind: 'surface',
            floorboard: true,
            y: surface.y - 10,
            height: 10,
        };
        const scene = {
            boxes: [box, board],
            surfaces: [surface],
            schematic: false,
            overflow: false,
        };
        const a = projectedScene(scene, '3d', 35, 75);
        const b = projectedScene(
            { ...scene, boxes: [{ ...box, x: 300, y: 200, z: 200 }, board] },
            '3d',
            35,
            75,
        );
        expect(a.viewBox).toBe(b.viewBox);
        expect(a.rows.map((row) => row.box.key)).toEqual(['board', 'item:1']);
        expect(b.rows.map((row) => row.box.key)).toEqual(['board', 'item:1']);
    });
});
