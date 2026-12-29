<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import InputError from '@/components/InputError.vue';
import { __ } from '@/composables/useTranslation';
import { shape } from '@/routes/rooms/layout';
import {
    rectangleFootprint,
    validFootprint,
} from '@/components/spatial/footprintGeometry';
import type {
    SpatialFootprint,
    SpatialSurface,
    FootprintVertex,
} from '@/types/spatial';

const props = defineProps<{
    surface: SpatialSurface & { epoch: string; shapeRevision: string };
    organizationId: number;
    roomId: number;
}>();
const emit = defineEmits<{ close: [] }>();
const original = () =>
    (props.surface.footprint ?? rectangleFootprint()).map((point) => ({
        ...point,
    }));
const vertices = ref<SpatialFootprint>(original());
const selected = ref(0);
const svg = ref<SVGSVGElement | null>(null);
const pointer = ref<number | null>(null);
const form = useForm<{
    epoch: string;
    revision: string;
    footprint: SpatialFootprint | null;
}>({
    epoch: props.surface.epoch,
    revision: props.surface.shapeRevision,
    footprint: null,
});
const valid = computed(() => validFootprint(vertices.value));
const changed = computed(
    () => JSON.stringify(vertices.value) !== JSON.stringify(original()),
);
const width = computed(() => props.surface.width);
const depth = computed(() => props.surface.depth);
const pad = computed(() => Math.max(width.value, depth.value) * 0.06);
const projected = computed(() =>
    vertices.value.map((p) => ({
        x: (p.x * width.value) / 10000,
        z: (p.z * depth.value) / 10000,
    })),
);
const polygon = computed(() =>
    projected.value.map((p) => p.x + ',' + p.z).join(' '),
);
const radius = computed(() => Math.max(width.value, depth.value) * 0.018);

watch(
    () => props.surface.shapeRevision,
    () => {
        vertices.value = original();
        selected.value = 0;
        form.clearErrors();
    },
);

function update(index: number, point: FootprintVertex) {
    vertices.value = vertices.value.map((p, i) =>
        i === index
            ? {
                  x: Math.round(Math.max(0, Math.min(10000, point.x))),
                  z: Math.round(Math.max(0, Math.min(10000, point.z))),
              }
            : p,
    );
}
function field(axis: 'x' | 'z', event: Event) {
    const value = Number((event.target as HTMLInputElement).value);
    if (Number.isFinite(value))
        update(selected.value, {
            ...vertices.value[selected.value],
            [axis]: value * 100,
        });
}
function start(event: PointerEvent, index: number) {
    if (event.button !== 0 || pointer.value !== null) return;
    selected.value = index;
    pointer.value = event.pointerId;
    svg.value?.setPointerCapture(event.pointerId);
}
function move(event: PointerEvent) {
    if (pointer.value !== event.pointerId) return;
    const matrix = svg.value?.getScreenCTM();
    if (!matrix) return;
    const point = new DOMPoint(event.clientX, event.clientY).matrixTransform(
        matrix.inverse(),
    );
    update(selected.value, {
        x: (point.x / width.value) * 10000,
        z: (point.y / depth.value) * 10000,
    });
}
function end(event: PointerEvent) {
    if (pointer.value === event.pointerId) pointer.value = null;
}
function add() {
    if (vertices.value.length >= 32) return;
    const a = vertices.value[selected.value],
        b = vertices.value[(selected.value + 1) % vertices.value.length];
    const next = {
        x: Math.round((a.x + b.x) / 2),
        z: Math.round((a.z + b.z) / 2),
    };
    if (vertices.value.some((p) => p.x === next.x && p.z === next.z)) return;
    vertices.value.splice(selected.value + 1, 0, next);
    selected.value++;
}
function remove() {
    if (vertices.value.length <= 3) return;
    vertices.value.splice(selected.value, 1);
    selected.value = Math.min(selected.value, vertices.value.length - 1);
}
function reset() {
    vertices.value = rectangleFootprint();
    selected.value = 0;
}
function save() {
    if (!valid.value || !changed.value || form.processing) return;
    form.epoch = props.surface.epoch;
    form.revision = props.surface.shapeRevision;
    form.footprint =
        JSON.stringify(vertices.value) === JSON.stringify(rectangleFootprint())
            ? null
            : vertices.value.map((p) => ({ ...p }));
    form.patch(
        shape.url({ organization: props.organizationId, room: props.roomId }),
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => emit('close'),
        },
    );
}
</script>
<template>
    <section class="space-y-3 rounded-xl border p-4">
        <h3 class="font-semibold">{{ __('room.layout_shape') }}</h3>
        <p class="text-sm text-muted-foreground">
            {{ __('room.layout_shape_hint') }}
        </p>
        <svg
            ref="svg"
            :viewBox="[-pad, -pad, width + 2 * pad, depth + 2 * pad].join(' ')"
            class="h-[clamp(16rem,40vh,24rem)] w-full touch-none rounded-lg border bg-muted/20"
            role="group"
            :aria-label="__('room.layout_shape')"
            @pointermove="move"
            @pointerup="end"
            @pointercancel="end"
            @lostpointercapture="end"
        >
            <rect
                x="0"
                y="0"
                :width="width"
                :height="depth"
                fill="none"
                stroke="currentColor"
                stroke-opacity=".35"
                stroke-dasharray="4 3"
                vector-effect="non-scaling-stroke"
            />
            <polygon
                :points="polygon"
                :class="valid ? 'text-brand' : 'text-destructive'"
                fill="currentColor"
                fill-opacity=".12"
                stroke="currentColor"
                vector-effect="non-scaling-stroke"
                stroke-width="2"
            />
            <circle
                v-for="(point, i) in projected"
                :key="i"
                :cx="point.x"
                :cy="point.z"
                :r="radius"
                :class="
                    selected === i
                        ? 'fill-brand stroke-brand'
                        : 'fill-card stroke-brand'
                "
                class="cursor-move"
                stroke-width="2"
                vector-effect="non-scaling-stroke"
                tabindex="0"
                role="button"
                :aria-label="__('room.layout_vertex') + ' ' + (i + 1)"
                :aria-pressed="selected === i"
                @pointerdown.stop="start($event, i)"
                @keydown.enter.prevent="selected = i"
                @keydown.space.prevent="selected = i"
            />
        </svg>
        <div class="grid gap-3 sm:grid-cols-3">
            <label class="text-sm"
                >{{ __('room.layout_vertex') }}
                <select
                    v-model="selected"
                    :aria-label="__('room.layout_vertex')"
                    class="mt-1 w-full rounded-lg border bg-card p-2"
                >
                    <option v-for="(_, i) in vertices" :key="i" :value="i">
                        {{ i + 1 }}
                    </option>
                </select>
            </label>
            <label
                v-for="axis in ['x', 'z'] as const"
                :key="axis"
                class="text-sm"
                >{{ axis.toUpperCase() }} (%)
                <input
                    type="number"
                    min="0"
                    max="100"
                    step=".01"
                    :value="vertices[selected][axis] / 100"
                    class="mt-1 w-full rounded-lg border bg-card p-2"
                    @input="field(axis, $event)"
                />
            </label>
        </div>
        <p class="text-xs text-muted-foreground">
            X: {{ Math.round((vertices[selected].x * width) / 10000) }}
            {{ __('measurements.units.mm') }} · Z:
            {{ Math.round((vertices[selected].z * depth) / 10000) }}
            {{ __('measurements.units.mm') }}
        </p>
        <p v-if="!valid" class="text-sm text-error-text">
            {{ __('room.layout_invalid_shape') }}
        </p>
        <InputError
            v-for="(error, key) in form.errors"
            :key="key"
            :message="error"
        />
        <div class="flex flex-wrap gap-2">
            <Button
                variant="outline"
                size="sm"
                :disabled="vertices.length >= 32 || form.processing"
                @click="add"
                ><DynamicIcon name="plus" />{{
                    __('room.layout_add_vertex')
                }}</Button
            >
            <Button
                variant="outline"
                size="sm"
                :disabled="vertices.length <= 3 || form.processing"
                @click="remove"
                ><DynamicIcon name="minus" />{{
                    __('room.layout_remove_vertex')
                }}</Button
            >
            <Button
                variant="outline"
                size="sm"
                :disabled="form.processing"
                @click="reset"
                ><DynamicIcon name="rotate-ccw" />{{
                    __('room.layout_reset_shape')
                }}</Button
            >
            <Button
                size="sm"
                :disabled="!valid || !changed || form.processing"
                @click="save"
                ><DynamicIcon name="check" />{{
                    __('room.layout_save_shape')
                }}</Button
            >
        </div>
    </section>
</template>
