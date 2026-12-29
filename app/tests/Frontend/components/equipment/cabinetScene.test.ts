import { describe, it, expect } from 'vitest';
import { cabinetScene } from '@/components/equipment/cabinetScene';
import { placeObjects, orientedSize } from '@/components/spatial/sceneGeometry';
import { projectedScene } from '@/components/spatial/sceneProjection';
import type {
    EquipmentScene,
    EquipmentSection,
    EquipmentShelf,
} from '@/types/equipment';
import type { SpatialObject } from '@/types/spatial';

const dimensions = (
    width: number | null,
    height: number | null,
    depth: number | null,
) => ({ width, height, depth });
const shelf = (
    id: number,
    width: number,
    height: number,
    depth: number,
    order: number,
): EquipmentShelf => ({
    id,
    name: 'Shelf ' + id,
    order,
    dimension: dimensions(width, height, depth),
    thickness: 18,
    edit: {},
    objects: [],
});
const section = (
    id: number,
    width: number,
    height: number,
    depth: number,
    shelves: EquipmentShelf[],
): EquipmentSection => ({
    id,
    code: String(id),
    name: 'Section ' + id,
    dimension: dimensions(width, height, depth),
    thickness: 18,
    edit: {},
    shelves,
});
const base = (sections: EquipmentSection[]): EquipmentScene => ({
    epoch: 'epoch',
    dimension: dimensions(1536, 2036, 600),
    thickness: 18,
    order: 'top_to_bottom',
    sections,
    objects: [],
});

describe('cabinet scene', () => {
    it('applies the imported cabinet color to every structural wall while preserving shelf-specific overrides', () => {
        const row = shelf(1, 400, 350, 300, 1);
        row.walls = {
            left: { enabled: true, color: '#112233' },
            right: { enabled: true, color: null },
        };
        const input = {
            ...base([
                section(1, 400, 1500, 300, [row]),
                section(2, 400, 1500, 300, [shelf(2, 400, 350, 300, 1)]),
            ]),
            wallColor: '#ffd478',
        };
        const actual = cabinetScene(input, 'Direct');
        expect(
            actual.boxes
                .filter(
                    (b) => b.kind === 'wall' && b.key !== 'shelf:1:wall:left',
                )
                .every((b) => b.color === '#ffd478'),
        ).toBe(true);
        expect(
            actual.boxes.find((b) => b.key === 'shelf:1:wall:left')?.color,
        ).toBe('#112233');
        expect(
            actual.boxes.find((b) => b.key === 'board:1')?.color,
        ).toBeUndefined();
        const reset = cabinetScene({ ...input, wallColor: null }, 'Direct');
        expect(
            reset.boxes.find((b) => b.key === 'back')?.color,
        ).toBeUndefined();
        expect(
            reset.boxes.find((b) => b.key === 'shelf:1:wall:left')?.color,
        ).toBe('#112233');
        expect(reset.surfaces).toEqual(actual.surfaces);
        const focused = cabinetScene(input, 'Direct', {}, 'shelf:1');
        expect(
            focused.boxes.find((b) => b.key === 'shelf:1:wall:right')?.color,
        ).toBe('#ffd478');
    });
    it('closes the cabinet at the rear without changing shelf depth or focused layout', () => {
        const input = {
            ...base([section(1, 600, 1700, 300, [shelf(1, 600, 350, 300, 1)])]),
            dimension: dimensions(636, 1770, 300),
            hasBackWall: true,
        };
        const actual = cabinetScene(input, 'Direct');
        const back = actual.boxes.find((b) => b.key === 'back');
        expect(back).toMatchObject({
            kind: 'wall',
            rearPanel: true,
            x: 18,
            y: 18,
            z: 282,
            width: 600,
            height: 1734,
            depth: 18,
        });
        expect(actual.overflow).toBe(false);
        for (const angle of [0, 90, 180, 270]) {
            const row = projectedScene(actual, '3d', angle).rows.find(
                (r) => r.box.key === 'back',
            );
            expect(row?.visibleFront).toBe(
                Math.cos((angle * Math.PI) / 180) >= 0,
            );
            expect(
                row?.pts.every(
                    (pt) => Number.isFinite(pt.x) && Number.isFinite(pt.y),
                ),
            ).toBe(true);
        }
        expect(projectedScene(actual, '3d', 35, 75).rows[0].box.key).toBe(
            'back',
        );
        expect(projectedScene(actual, '3d', 215, 75).rows.at(-1)?.box.key).toBe(
            'back',
        );
        const open = cabinetScene({ ...input, hasBackWall: false }, 'Direct');
        expect(open.boxes.some((b) => b.key === 'back')).toBe(false);
        expect(open.surfaces).toEqual(actual.surfaces);
        const focused = cabinetScene(input, 'Direct', {}, 'shelf:1');
        expect(focused.boxes.some((b) => b.key === 'back')).toBe(false);
        expect(focused.surfaces[0].depth).toBe(300);
    });
    it('retains physical scale and independent heights in unequal sections', () => {
        const input = base([
            section(1, 600, 2000, 500, [
                shelf(1, 600, 300, 500, 1),
                shelf(2, 600, 700, 500, 2),
            ]),
            section(2, 882, 1600, 400, [
                shelf(3, 882, 550, 400, 1),
                shelf(4, 882, 250, 400, 2),
            ]),
        ]);
        const actual = cabinetScene(input, 'Direct');
        const [a, b, c, d] = actual.surfaces;
        expect(a.width).toBe(600);
        expect(c.width).toBe(882);
        expect(a.y - b.y).toBe(718);
        expect(c.y - d.y).toBe(268);
        expect(c.x - a.x).toBe(618);
        expect(a.depth).toBe(500);
        expect(c.depth).toBe(400);
        expect(actual.overflow).toBe(false);
        const reversed = cabinetScene(
            { ...input, order: 'bottom_to_top' },
            'Direct',
        );
        expect(reversed.surfaces[0].y).toBeLessThan(reversed.surfaces[1].y);
    });
    it('packs unequal widths into tiers independently, using tallest height in the tier', () => {
        const input = base([
            section(1, 1000, 1500, 500, [
                shelf(1, 400, 300, 500, 1),
                shelf(2, 600, 500, 500, 2),
                shelf(3, 700, 300, 500, 3),
            ]),
        ]);
        const actual = cabinetScene(input, 'Direct');
        const [a, b, c] = actual.surfaces;
        expect(a.y).toBe(b.y);
        expect(b.x - a.x).toBe(400);
        expect(c.y).toBeLessThan(a.y);
    });
    it('reconstructs the imported 800 × 300 × 1770 staggered cabinet by actual shelf rows', () => {
        const left = [310, 490, 310, 490, 310];
        const right = [490, 310, 490, 310, 490];
        const sides = [left, right].map((widths, side) => ({
            ...section(
                side + 1,
                490,
                1770,
                300,
                widths.map((width, row) => ({
                    ...shelf(side * 5 + row + 1, width, 350, 300, row + 1),
                    thickness: null,
                })),
            ),
            thickness: 10,
        }));
        const input = {
            ...base(sides),
            dimension: dimensions(800, 1770, 300),
            thickness: null,
        };
        for (const order of ['top_to_bottom', 'bottom_to_top'] as const) {
            const scene = cabinetScene({ ...input, order }, 'Direct');
            expect(scene.overflow).toBe(false);
            expect(scene.surfaces.map((s) => s.key)).toEqual(
                Array.from({ length: 10 }, (_, i) => `shelf:${i + 1}`),
            );
            const dividers = scene.boxes.filter((b) =>
                b.key.startsWith('divider:'),
            );
            expect(dividers).toHaveLength(5);
            expect(dividers.map((d) => d.x + d.width / 2)).toEqual(left);
            for (let row = 0; row < 5; row++) {
                const a = scene.surfaces[row],
                    b = scene.surfaces[row + 5];
                expect(a.y).toBe(b.y);
                expect(a.x + a.width).toBe(b.x);
                expect(b.x + b.width).toBe(800);
                expect(a.width).toBe(left[row]);
                expect(b.width).toBe(right[row]);
                expect(a.height).toBe(350);
                if (row > 0)
                    expect(Math.abs(a.y - scene.surfaces[row - 1].y)).toBe(350);
            }
            expect(
                scene.boxes.every(
                    (b) =>
                        b.x >= 0 &&
                        b.x + b.width <= 800 &&
                        b.y >= 0 &&
                        b.y + b.height <= 1770,
                ),
            ).toBe(true);
            expect(scene.boxes.filter((b) => b.key === 'top')).toHaveLength(1);
            const focused = cabinetScene(
                { ...input, order },
                'Direct',
                {},
                'shelf:7',
            );
            expect(focused.surfaces[0]).toMatchObject({
                x: 0,
                y: 0,
                width: 310,
                depth: 300,
                height: 350,
            });
        }
    });
    it('keeps the imported 1400 × 450 × 2400 cabinet with six and three shelves as independent columns', () => {
        const left = [430, 380, 380, 380, 380, 380];
        const right = [400, 340, 1610];
        const input = {
            ...base(
                [left, right].map((heights, side) => ({
                    ...section(
                        side + 1,
                        side ? 910 : 470,
                        2400,
                        450,
                        heights.map((height, row) => ({
                            ...shelf(
                                side * 6 + row + 1,
                                side ? 900 : 450,
                                height,
                                450,
                                row + 1,
                            ),
                            thickness: null,
                        })),
                    ),
                    thickness: 10,
                })),
            ),
            dimension: dimensions(1400, 2400, 450),
            thickness: null,
        };
        const scene = cabinetScene(input, 'Direct');
        expect(scene.overflow).toBe(false);
        expect(scene.surfaces).toHaveLength(9);
        const [a, b] = scene.surfaces;
        const [c, d] = scene.surfaces.slice(6);
        expect(a.x).toBe(b.x);
        expect(c.x).toBe(d.x);
        expect(a.x).not.toBe(c.x);
        expect(a.y - b.y).not.toBe(c.y - d.y);
        expect(
            scene.boxes.filter((b) => b.key.startsWith('divider:')),
        ).toHaveLength(1);
        expect(scene.boxes.filter((b) => b.key === 'top')).toHaveLength(1);
        expect(
            scene.boxes.every(
                (b) =>
                    b.x >= 0 &&
                    b.x + b.width <= 1400 &&
                    b.y >= 0 &&
                    b.y + b.height <= 2400,
            ),
        ).toBe(true);
    });
    it('does not infer staggered rows for mismatched measured heights or missing dimensions', () => {
        const input = {
            ...base([
                section(1, 490, 1770, 300, [
                    shelf(1, 310, 350, 300, 1),
                    shelf(2, 490, 350, 300, 2),
                ]),
                section(2, 490, 1770, 300, [
                    shelf(3, 490, 300, 300, 1),
                    shelf(4, 310, 350, 300, 2),
                ]),
            ]),
            dimension: dimensions(800, 1770, 300),
            thickness: null,
        };
        const scene = cabinetScene(input, 'Direct');
        expect(scene.overflow).toBe(true);
        expect(
            scene.boxes.filter((b) => b.key.startsWith('divider:row:')),
        ).toHaveLength(0);
        input.sections[1].shelves[0].dimension.height = null;
        const schematic = cabinetScene(input, 'Direct');
        expect(schematic.schematic).toBe(true);
        expect(
            schematic.boxes.filter((b) => b.key.startsWith('divider:row:')),
        ).toHaveLength(0);
    });
    it('does not stretch a known object in order to fit; marks missing sizes and overflow', () => {
        const object: SpatialObject = {
            key: 'item_shelf:1',
            kind: 'item',
            name: 'Part',
            quantity: '1',
            serial: null,
            image: null,
            href: '/',
            editable: true,
            included: true,
            dimension: dimensions(100, 200, 300),
            pose: {
                x: 2500,
                z: 5000,
                yaw: 90,
                pitch: 90,
                yMm: 100,
                generation: 'g',
                revision: 'r',
            },
        };
        const row = shelf(1, 800, 150, 450, 1);
        row.objects = [object];
        const input = base([section(1, 800, 1000, 450, [row])]);
        const actual = cabinetScene(input, 'Direct', {}, 'shelf:1');
        const box = actual.boxes.find((b) => b.kind === 'object')!;
        expect(
            orientedSize({ width: 100, height: 200, depth: 300 }, 90, 90),
        ).toEqual({ width: 200, height: 300, depth: 100 });
        expect([box.width, box.height, box.depth, box.x, box.y, box.z]).toEqual(
            [200, 300, 100, 150, 100, 175],
        );
        expect(actual.overflow).toBe(true);
        expect(
            projectedScene(actual, '3d', 35)
                .viewBox.split(' ')
                .map(Number)
                .every(Number.isFinite),
        ).toBe(true);
        row.objects = [
            { ...object, dimension: dimensions(null, 100, null), pose: null },
        ];
        const schematic = cabinetScene(input, 'Direct', {}, 'shelf:1');
        expect(schematic.schematic).toBe(true);
        expect(placeObjects(schematic.surfaces[0])[0].height).toBe(100);
    });
});

it('keeps automatically arranged objects clear of saved positions and preserves a shelf wall color', () => {
    const first: SpatialObject = {
        key: 'item_shelf:10',
        kind: 'item',
        name: 'Pinned',
        quantity: '1',
        serial: null,
        image: null,
        href: '/',
        editable: true,
        included: true,
        dimension: dimensions(100, 100, 100),
        pose: {
            x: 0,
            z: 0,
            yaw: 0,
            pitch: 0,
            yMm: 0,
            generation: 'g',
            revision: 'r',
        },
    };
    const second: SpatialObject = {
        ...first,
        key: 'item_shelf:11',
        pose: null,
    };
    const row = shelf(10, 600, 400, 400, 1);
    row.objects = [second, first];
    row.walls = { left: { enabled: true, color: '#112233' } };
    const scene = cabinetScene(
        base([section(1, 600, 1000, 400, [row])]),
        'Direct',
        {},
        'shelf:10',
    );
    expect(scene.boxes.find((b) => b.key === 'item_shelf:10')?.x).toBe(0);
    expect(scene.boxes.find((b) => b.key === 'item_shelf:11')?.x).toBe(100);
    expect(scene.boxes.find((b) => b.key === 'shelf:10:wall:left')?.color).toBe(
        '#112233',
    );
});
