<script setup lang="ts">
import { computed } from 'vue';
import { worldFootprint } from './footprintGeometry';
import { project, type ScreenPoint } from './sceneProjection';
import type { SpatialSurface, SpatialView } from '@/types/spatial';
const props = defineProps<{
    surface: SpatialSurface;
    view: SpatialView;
    angle: number;
    elevation: number;
}>();
const polygon = (points: ScreenPoint[]) =>
    points.map((p) => p.x + ',' + p.y).join(' ');
const geometry = computed(() => {
    const footprint = worldFootprint(props.surface);
    const vertices = (height: number) =>
        footprint.map((p) =>
            project(
                { ...p, y: props.surface.y + height },
                props.view,
                props.angle,
                props.elevation,
            ),
        );
    const floor = vertices(0),
        ceiling = vertices(props.surface.height);
    return {
        floor: polygon(floor),
        walls: floor.map((p, i) =>
            polygon([
                p,
                floor[(i + 1) % floor.length],
                ceiling[(i + 1) % floor.length],
                ceiling[i],
            ]),
        ),
    };
});
</script>
<template>
    <g pointer-events="none" class="text-muted-foreground">
        <polygon
            v-if="view !== 'front'"
            :points="geometry.floor"
            fill="currentColor"
            fill-opacity=".10"
            stroke="currentColor"
            vector-effect="non-scaling-stroke"
            stroke-width=".9"
        />
        <template v-if="view !== 'top'">
            <polygon
                v-for="(wall, i) in geometry.walls"
                :key="i"
                :points="wall"
                fill="currentColor"
                fill-opacity=".05"
                stroke="currentColor"
                vector-effect="non-scaling-stroke"
                stroke-width=".8"
            />
        </template>
    </g>
</template>
