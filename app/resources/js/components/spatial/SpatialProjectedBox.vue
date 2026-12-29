<script setup lang="ts">
import type { SceneBox, SpatialView } from '@/types/spatial';
import type { ProjectedBox } from './sceneProjection';

defineProps<{
    row: ProjectedBox;
    view: SpatialView;
    selected: boolean;
    movable: boolean;
}>();
const emit = defineEmits<{
    start: [event: PointerEvent, box: SceneBox];
    select: [key: string];
}>();
</script>
<template>
    <g
        :class="
            row.box.kind === 'object'
                ? movable
                    ? 'cursor-move text-brand'
                    : view === '3d'
                      ? 'text-brand'
                      : 'cursor-pointer text-brand'
                : 'text-muted-foreground'
        "
        :tabindex="row.box.kind === 'object' ? 0 : undefined"
        :role="row.box.kind === 'object' ? 'button' : undefined"
        :aria-label="row.box.label || undefined"
        :pointer-events="row.box.kind === 'boundary' ? 'none' : undefined"
        :aria-pressed="row.box.kind === 'object' ? selected : undefined"
        @pointerdown.stop="emit('start', $event, row.box)"
        @keydown.enter.prevent="
            row.box.kind === 'object' && emit('select', row.box.key)
        "
        @keydown.space.prevent="
            row.box.kind === 'object' && emit('select', row.box.key)
        "
    >
        <title>{{ row.box.label }}</title>
        <template v-if="view === '3d'">
            <polygon
                :points="row.visibleFront ? row.front : row.back"
                :fill="
                    row.box.color ??
                    (row.box.kind === 'object' ? '#bcd3e5' : '#b3b5b7')
                "
                :fill-opacity="
                    row.box.rearPanel
                        ? 1
                        : row.box.kind === 'object'
                          ? 0.9
                          : row.box.kind === 'boundary'
                            ? 0.08
                            : 0.4
                "
                stroke="currentColor"
                vector-effect="non-scaling-stroke"
                :stroke-width="selected ? 2.5 : 0.8"
                :stroke-dasharray="row.box.schematic ? '4 3' : undefined"
            />
            <image
                v-if="row.box.image && row.box.kind === 'object'"
                :href="row.box.image"
                :width="row.box.width"
                :height="row.box.height"
                :transform="row.texture"
                preserveAspectRatio="xMidYMid meet"
                pointer-events="none"
            />
            <polygon
                :points="row.side"
                :fill="row.box.color ?? '#718096'"
                :fill-opacity="row.box.kind === 'boundary' ? 0.1 : 0.5"
                stroke="currentColor"
                vector-effect="non-scaling-stroke"
                stroke-width=".8"
            />
            <polygon
                :points="row.topFace"
                :fill="row.box.color ?? '#e2e8f0'"
                :fill-opacity="row.box.kind === 'boundary' ? 0.12 : 0.72"
                stroke="currentColor"
                vector-effect="non-scaling-stroke"
                stroke-width=".8"
            />
        </template>
        <template v-else>
            <rect
                :x="row.left"
                :y="row.top"
                :width="row.width"
                :height="row.height"
                :fill="
                    row.box.color ??
                    (row.box.kind === 'object' ? '#cbdce9' : '#a4aab2')
                "
                :fill-opacity="
                    row.box.kind === 'object'
                        ? 0.8
                        : row.box.kind === 'boundary'
                          ? 0.08
                          : 0.24
                "
                stroke="currentColor"
                vector-effect="non-scaling-stroke"
                :stroke-width="selected ? 2.5 : 0.9"
                :stroke-dasharray="row.box.schematic ? '4 3' : undefined"
            />
            <image
                v-if="row.box.image && row.box.kind === 'object'"
                :href="row.box.image"
                :x="row.left"
                :y="row.top"
                :width="row.width"
                :height="row.height"
                preserveAspectRatio="xMidYMid meet"
                pointer-events="none"
            />
        </template>
    </g>
</template>
