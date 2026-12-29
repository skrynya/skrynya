<script setup lang="ts">
import { computed, ref } from 'vue';
import type { SpatialDragPosition } from './spatialDrag';
import { DEFAULT_CAMERA, type SpatialCamera } from './spatialCamera';
import { projectedScene } from './sceneProjection';
import {
    useSpatialInteraction,
    type SpatialInteractionProps,
} from './useSpatialInteraction';
import SpatialProjectedBox from './SpatialProjectedBox.vue';
import SpatialFootprintOutline from './SpatialFootprintOutline.vue';

const props = defineProps<
    SpatialInteractionProps & {
        cameraLabel?: string;
        selected: string | null;
    }
>();
const emit = defineEmits<{
    select: [key: string];
    move: [key: string, position: SpatialDragPosition];
    rotate: [camera: SpatialCamera];
}>();
const svg = ref<SVGSVGElement | null>(null);
const projection = computed(() =>
    projectedScene(
        props.scene,
        props.view,
        props.angle,
        props.elevation ?? DEFAULT_CAMERA.elevation,
    ),
);

function coordinates(event: PointerEvent) {
    const matrix = svg.value?.getScreenCTM();
    return matrix
        ? new DOMPoint(event.clientX, event.clientY).matrixTransform(
              matrix.inverse(),
          )
        : null;
}
const { orbit, dragging, canMove, start, move, end, keyboard } =
    useSpatialInteraction(
        props,
        {
            coordinates,
            capture: (pointer) => svg.value?.setPointerCapture(pointer),
            frame: () => projection.value.viewBox,
        },
        {
            select: (key) => emit('select', key),
            move: (key, position) => emit('move', key, position),
            rotate: (camera) => emit('rotate', camera),
        },
    );
</script>
<template>
    <svg
        ref="svg"
        :viewBox="dragging?.frame ?? projection.viewBox"
        class="h-[clamp(20rem,55vh,42rem)] w-full touch-none rounded-xl border bg-muted/25"
        role="group"
        :class="
            dragging || orbit
                ? 'cursor-grabbing'
                : view === '3d'
                  ? 'cursor-grab'
                  : ''
        "
        :tabindex="view === '3d' ? 0 : undefined"
        :aria-label="view === '3d' ? cameraLabel : undefined"
        @keydown="keyboard"
        @pointerdown="start($event)"
        @pointermove="move"
        @pointerup="end($event)"
        @pointercancel="end($event, true)"
        @lostpointercapture="end($event, true)"
    >
        <SpatialFootprintOutline
            v-for="surface in scene.surfaces.filter(
                (surface) => surface.footprint,
            )"
            :key="surface.key + ':footprint'"
            :surface="surface"
            :view="view"
            :angle="angle"
            :elevation="elevation ?? DEFAULT_CAMERA.elevation"
        />
        <SpatialProjectedBox
            v-for="row in projection.rows"
            :key="row.box.key"
            :row="row"
            :view="view"
            :selected="selected === row.box.key"
            :movable="canMove(row.box)"
            @start="start"
            @select="emit('select', $event)"
        />
    </svg>
</template>
