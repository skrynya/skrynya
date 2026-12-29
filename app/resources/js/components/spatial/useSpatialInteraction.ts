import { computed, ref, watch } from 'vue';
import type {
    SceneBox,
    SpatialScene,
    SpatialSurface,
    SpatialView,
} from '@/types/spatial';
import type { ScreenPoint } from './sceneProjection';
import {
    dragDelta,
    dragPosition,
    type SpatialDragAxis,
    type SpatialDragPosition,
} from './spatialDrag';
import {
    DEFAULT_CAMERA,
    orbitCamera,
    rotateCamera,
    type OrbitGesture,
    type SpatialCamera,
} from './spatialCamera';

export type SpatialInteractionProps = {
    scene: SpatialScene;
    view: SpatialView;
    angle: number;
    elevation?: number;
    canDrag?: boolean;
    dragAxis?: SpatialDragAxis;
};
type InteractionViewport = {
    coordinates: (event: PointerEvent) => ScreenPoint | null;
    capture: (pointer: number) => void;
    frame: () => string;
};
type InteractionEvents = {
    select: (key: string) => void;
    move: (key: string, position: SpatialDragPosition) => void;
    rotate: (camera: SpatialCamera) => void;
};

export function useSpatialInteraction(
    props: SpatialInteractionProps,
    viewport: InteractionViewport,
    events: InteractionEvents,
) {
    const orbit = ref<OrbitGesture | null>(null);
    const camera = computed(() => ({
        angle: props.angle,
        elevation: props.elevation ?? DEFAULT_CAMERA.elevation,
    }));
    const dragging = ref<{
        box: SceneBox;
        surface: SpatialSurface;
        start: ScreenPoint;
        client: ScreenPoint;
        camera: SpatialCamera;
        axis: SpatialDragAxis;
        view: SpatialView;
        frame: string;
        moved: boolean;
        pointer: number;
    } | null>(null);
    function canMove(box?: SceneBox) {
        return !!(
            props.canDrag &&
            (props.view === 'top' || props.view === '3d') &&
            props.scene.surfaces.length === 1 &&
            box?.kind === 'object' &&
            box.object?.editable &&
            box.surfaceKey === props.scene.surfaces[0].key
        );
    }
    function start(event: PointerEvent, box?: SceneBox) {
        if (event.button !== 0 || orbit.value || dragging.value) return;
        if (box && canMove(box) && !event.shiftKey) {
            const point = viewport.coordinates(event);
            if (!point) return;
            events.select(box.key);
            dragging.value = {
                box,
                surface: props.scene.surfaces[0],
                start: point,
                client: { x: event.clientX, y: event.clientY },
                camera: camera.value,
                axis: props.view === 'top' ? 'xz' : (props.dragAxis ?? 'xz'),
                view: props.view,
                frame: viewport.frame(),
                pointer: event.pointerId,
                moved: false,
            };
            viewport.capture(event.pointerId);
            return;
        }
        if (props.view === '3d') {
            orbit.value = {
                pointer: event.pointerId,
                x: event.clientX,
                y: event.clientY,
                camera: camera.value,
                target: box?.kind === 'object' ? box.key : undefined,
                moved: false,
            };
            viewport.capture(event.pointerId);
            return;
        }
        if (box?.kind === 'object') events.select(box.key);
    }
    function move(event: PointerEvent) {
        if (orbit.value?.pointer === event.pointerId) {
            const next = orbitCamera(orbit.value, event.clientX, event.clientY);
            if (next) events.rotate(next);
            return;
        }
        const drag = dragging.value;
        if (!drag || event.pointerId !== drag.pointer) return;
        if (
            !drag.moved &&
            Math.hypot(
                event.clientX - drag.client.x,
                event.clientY - drag.client.y,
            ) < 4
        )
            return;
        const point = viewport.coordinates(event);
        if (!point) return;
        drag.moved = true;
        const delta = dragDelta(
            { x: point.x - drag.start.x, y: point.y - drag.start.y },
            drag.camera,
            drag.axis,
            drag.view,
        );
        events.move(
            drag.box.key,
            dragPosition(drag.box, drag.surface, delta, drag.axis === 'y'),
        );
    }
    function end(event: PointerEvent, cancelled = false) {
        if (orbit.value?.pointer === event.pointerId) {
            const gesture = orbit.value;
            orbit.value = null;
            if (!cancelled) {
                const next = orbitCamera(gesture, event.clientX, event.clientY);
                if (next) events.rotate(next);
                else if (!gesture.moved && gesture.target)
                    events.select(gesture.target);
            }
        }
        if (dragging.value?.pointer === event.pointerId) {
            if (!cancelled) move(event);
            dragging.value = null;
        }
    }
    function keyboard(event: KeyboardEvent) {
        if (props.view !== '3d' || dragging.value || orbit.value) return;
        const offsets: Record<string, [number, number]> = {
            ArrowLeft: [-15, 0],
            ArrowRight: [15, 0],
            ArrowUp: [0, 5],
            ArrowDown: [0, -5],
        };
        const delta = offsets[event.key];
        if (!delta) return;
        event.preventDefault();
        events.rotate(rotateCamera(camera.value, ...delta));
    }
    watch(
        [
            () => props.view,
            () => props.canDrag,
            () => props.dragAxis,
            () => props.scene.surfaces.map((surface) => surface.key).join(','),
        ],
        () => {
            orbit.value = null;
            dragging.value = null;
        },
    );
    return { orbit, dragging, canMove, start, move, end, keyboard };
}
