import { expect, it } from 'vite-plus/test';
import {
    fitsFootprint,
    rectangleFootprint,
    validFootprint,
} from '@/components/spatial/footprintGeometry';
import { spatialEnclosure } from '@/components/spatial/spatialEnclosure';
import { projectedScene } from '@/components/spatial/sceneProjection';
import type { SpatialFootprint, SpatialSurface } from '@/types/spatial';

const outline: SpatialFootprint = [
    { x: 0, z: 0 },
    { x: 10000, z: 0 },
    { x: 10000, z: 4000 },
    { x: 4000, z: 4000 },
    { x: 4000, z: 10000 },
    { x: 0, z: 10000 },
];
const surface: SpatialSurface = {
    key: 'room:1',
    label: 'Room',
    x: 0,
    y: 0,
    z: 0,
    width: 6000,
    depth: 5000,
    height: 3000,
    schematic: false,
    footprint: outline,
    objects: [],
};

it('allows concave outlines but rejects self-intersection, duplicate and zero-area shapes', () => {
    expect(validFootprint(outline)).toBe(true);
    expect(validFootprint(rectangleFootprint())).toBe(true);
    expect(
        validFootprint([
            { x: 0, z: 0 },
            { x: 10000, z: 10000 },
            { x: 0, z: 10000 },
            { x: 10000, z: 0 },
        ]),
    ).toBe(false);
    expect(
        validFootprint([
            { x: 0, z: 0 },
            { x: 0, z: 0 },
            { x: 0, z: 10000 },
        ]),
    ).toBe(false);
    expect(
        validFootprint([
            { x: 0, z: 0 },
            { x: 5000, z: 0 },
            { x: 10000, z: 0 },
        ]),
    ).toBe(false);
});
it('detects the missing area of an L-shaped room and keeps an empty room visible', () => {
    expect(
        fitsFootprint(surface, { x: 0, z: 0, width: 2400, depth: 5000 }),
    ).toBe(true);
    expect(
        fitsFootprint(surface, { x: 2500, z: 2100, width: 100, depth: 100 }),
    ).toBe(false);
    expect(
        fitsFootprint(surface, { x: 2200, z: 1800, width: 600, depth: 600 }),
    ).toBe(false);
    const scene = spatialEnclosure(surface);
    expect(scene.boxes).toHaveLength(0);
    for (const view of ['front', 'top', '3d'] as const) {
        const dimensions = projectedScene(scene, view, 35, 30)
            .viewBox.split(' ')
            .map(Number);
        expect(dimensions[2]).toBeGreaterThanOrEqual(6000);
        expect(dimensions[3]).toBeGreaterThan(1000);
    }
});
