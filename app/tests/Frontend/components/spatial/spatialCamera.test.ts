import { describe, expect, it } from 'vitest';
import {
    DEFAULT_CAMERA,
    orbitCamera,
    rotateCamera,
    type OrbitGesture,
} from '@/components/spatial/spatialCamera';
import { project, projectedScene } from '@/components/spatial/sceneProjection';
import type { SpatialScene } from '@/types/spatial';

const scene: SpatialScene = {
    boxes: [
        {
            key: 'cabinet',
            kind: 'wall',
            label: 'Cabinet',
            x: 0,
            y: 0,
            z: 0,
            width: 800,
            height: 1770,
            depth: 300,
        },
    ],
    surfaces: [],
    schematic: false,
    overflow: false,
};

describe('spatial camera', () => {
    it('rotates continuously across 360 degrees and limits elevation', () => {
        expect(rotateCamera({ angle: 355, elevation: 30 }, 15, 100)).toEqual({
            angle: 10,
            elevation: 75,
        });
        expect(rotateCamera({ angle: 5, elevation: 30 }, -15, -100)).toEqual({
            angle: 350,
            elevation: 0,
        });
    });
    it('distinguishes a pick from an orbit, including a drag back to the starting point', () => {
        const gesture: OrbitGesture = {
            pointer: 1,
            x: 100,
            y: 100,
            camera: DEFAULT_CAMERA,
            target: 'item:1',
            moved: false,
        };
        expect(orbitCamera(gesture, 102, 101)).toBeNull();
        expect(gesture.moved).toBe(false);
        const rotated = orbitCamera(gesture, 200, 50)!;
        expect(rotated.angle).toBeCloseTo(90);
        expect(rotated.elevation).toBeCloseTo(47.5);
        expect(gesture.moved).toBe(true);
        expect(orbitCamera(gesture, 100, 100)).toEqual(DEFAULT_CAMERA);
        expect(gesture.moved).toBe(true);
    });
    it('keeps all rotated corners visible at a constant scale and preserves the underlying geometry', () => {
        const original = structuredClone(scene);
        const initial = projectedScene(scene, '3d', 35, 30)
            .viewBox.split(' ')
            .map(Number);
        for (const angle of [0, 45, 90, 135, 180, 225, 270, 315, 359]) {
            for (const tilt of [0, 30, 75]) {
                const result = projectedScene(scene, '3d', angle, tilt);
                const [x, y, width, height] = result.viewBox
                    .split(' ')
                    .map(Number);
                expect(width).toBeCloseTo(initial[2]);
                expect(height).toBeCloseTo(initial[3]);
                const center = project(
                    { x: 400, y: 885, z: 150 },
                    '3d',
                    angle,
                    tilt,
                );
                expect(x + width / 2).toBeCloseTo(center.x);
                expect(y + height / 2).toBeCloseTo(center.y);
                expect(
                    result.rows.every((row) =>
                        row.pts.every(
                            (p) =>
                                p.x >= x &&
                                p.x <= x + width &&
                                p.y >= y &&
                                p.y <= y + height,
                        ),
                    ),
                ).toBe(true);
            }
        }
        expect(scene).toEqual(original);
    });
    it('leaves the front and top views unchanged by camera rotation', () => {
        for (const view of ['front', 'top'] as const) {
            // Compare projected bounds rather than unused 3D face metadata.
            const a = projectedScene(scene, view, 35, 30);
            const b = projectedScene(scene, view, 250, 75);
            expect(a.viewBox).toBe(b.viewBox);
            expect(a.rows[0].pts).toEqual(b.rows[0].pts);
        }
    });
});
