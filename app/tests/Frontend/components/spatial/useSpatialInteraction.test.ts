import { describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, reactive } from 'vue';
import {
    useSpatialInteraction,
    type SpatialInteractionProps,
} from '@/components/spatial/useSpatialInteraction';
import type { SceneBox, SpatialSurface, SpatialObject } from '@/types/spatial';

const object: SpatialObject = {
    key: 'item:1',
    kind: 'item',
    name: 'Test',
    quantity: '1',
    serial: null,
    dimension: { width: 100, height: 100, depth: 100 },
    pose: null,
    editable: true,
    included: true,
    image: null,
    href: '#',
};
const surface: SpatialSurface = {
    key: 'shelf:1',
    label: 'Shelf',
    x: 0,
    y: 0,
    z: 0,
    width: 500,
    depth: 400,
    height: 300,
    schematic: false,
    objects: [object],
};
const box: SceneBox = {
    key: object.key,
    kind: 'object',
    label: object.name,
    x: 100,
    y: 0,
    z: 100,
    width: 100,
    height: 100,
    depth: 100,
    object,
    surfaceKey: surface.key,
};
const event = (
    clientX: number,
    clientY: number,
    pointerId = 1,
    shiftKey = false,
) => ({ button: 0, pointerId, clientX, clientY, shiftKey }) as PointerEvent;
function setup(overrides: Partial<SpatialInteractionProps> = {}) {
    const props = reactive<SpatialInteractionProps>({
        scene: {
            boxes: [box],
            surfaces: [surface],
            schematic: false,
            overflow: false,
        },
        view: '3d',
        angle: 0,
        elevation: 30,
        canDrag: true,
        dragAxis: 'xz',
        ...overrides,
    });
    const scope = effectScope();
    const events = { select: vi.fn(), move: vi.fn(), rotate: vi.fn() };
    const viewport = {
        coordinates: (e: PointerEvent) => ({ x: e.clientX, y: e.clientY }),
        capture: vi.fn(),
        frame: vi.fn(() => '0 0 100 100'),
    };
    const controller = scope.run(() =>
        useSpatialInteraction(props, viewport, events),
    )!;
    return { props, scope, events, viewport, controller };
}

describe('spatial interaction', () => {
    it('captures a draggable object, freezes the frame, ignores unrelated pointers and moves on the shelf plane', () => {
        const { scope, events, viewport, controller } = setup();
        try {
            controller.start(event(0, 0), box);
            expect(events.select).toHaveBeenCalledWith(box.key);
            expect(viewport.capture).toHaveBeenCalledWith(1);
            expect(controller.dragging.value?.frame).toBe('0 0 100 100');
            viewport.frame.mockReturnValue('0 0 200 200');
            controller.move(event(1, 1));
            controller.move(event(40, 20, 2));
            expect(events.move).not.toHaveBeenCalled();
            controller.move(event(40, 20));
            expect(controller.dragging.value?.frame).toBe('0 0 100 100');
            expect(events.move).toHaveBeenLastCalledWith(box.key, {
                x: 3500,
                z: 4667,
            });
            expect(events.rotate).not.toHaveBeenCalled();
            controller.end(event(40, 20));
            expect(controller.dragging.value).toBeNull();
        } finally {
            scope.stop();
        }
    });
    it('orbits without changing placement on Shift or an uneditable object, selecting only on click', () => {
        const { scope, events, controller } = setup();
        try {
            controller.start(event(0, 0, 1, true), box);
            controller.move(event(50, -20));
            controller.end(event(50, -20));
            expect(events.rotate).toHaveBeenLastCalledWith({
                angle: 27.5,
                elevation: 37,
            });
            expect(events.move).not.toHaveBeenCalled();
            expect(events.select).not.toHaveBeenCalled();
            const locked = { ...box, object: { ...object, editable: false } };
            controller.start(event(10, 10), locked);
            controller.end(event(11, 11));
            expect(events.select).toHaveBeenCalledWith(box.key);
            expect(controller.dragging.value).toBeNull();
        } finally {
            scope.stop();
        }
    });
    it('keeps whole-scene and front views read-only and clears a gesture when scope changes', async () => {
        const { scope, props, events, controller } = setup();
        try {
            controller.start(event(0, 0), box);
            props.canDrag = false;
            await nextTick();
            controller.end(event(40, 20));
            expect(events.move).not.toHaveBeenCalled();
            controller.start(event(0, 0), box);
            controller.move(event(40, 20));
            controller.end(event(40, 20));
            expect(events.rotate).toHaveBeenCalled();
            props.view = 'front';
            await nextTick();
            controller.start(event(0, 0), box);
            controller.move(event(40, 20));
            expect(events.select).toHaveBeenLastCalledWith(box.key);
            expect(events.move).not.toHaveBeenCalled();
        } finally {
            scope.stop();
        }
    });
    it('moves top view in XZ, and only handles camera arrow keys in 3D', async () => {
        const { scope, props, events, controller } = setup({
            view: 'top',
            dragAxis: 'y',
        });
        try {
            controller.start(event(0, 0), box);
            controller.end(event(40, 20));
            expect(events.move).toHaveBeenLastCalledWith(box.key, {
                x: 3500,
                z: 4000,
            });
            const preventDefault = vi.fn();
            const keyboard = {
                key: 'ArrowUp',
                preventDefault,
            } as unknown as KeyboardEvent;
            controller.keyboard(keyboard);
            expect(events.rotate).not.toHaveBeenCalled();
            props.view = '3d';
            await nextTick();
            controller.keyboard(keyboard);
            expect(events.rotate).toHaveBeenLastCalledWith({
                angle: 0,
                elevation: 35,
            });
            expect(preventDefault).toHaveBeenCalled();
        } finally {
            scope.stop();
        }
    });
});
