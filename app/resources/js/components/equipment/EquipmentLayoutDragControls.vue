<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import type { SpatialDragAxis } from '@/components/spatial/spatialDrag';
defineProps<{ editable: boolean }>();
const dragAxis = defineModel<SpatialDragAxis>({ required: true });
</script>
<template>
    <div class="flex flex-wrap items-center gap-3">
        <p class="flex-1 basis-80 text-sm text-muted-foreground">
            {{
                __(
                    editable
                        ? 'equipment.drag_3d_hint'
                        : 'equipment.camera_hint',
                )
            }}
        </p>
        <label
            v-if="editable"
            class="flex flex-wrap items-center gap-2 text-sm"
        >
            {{ __('equipment.drag_axis') }}
            <select
                v-model="dragAxis"
                :aria-label="__('equipment.drag_axis')"
                class="rounded-lg border bg-card px-3 py-2 text-sm"
            >
                <option
                    v-for="axis in ['xz', 'x', 'y', 'z'] as const"
                    :key="axis"
                    :value="axis"
                >
                    {{ __('equipment.drag_axis_' + axis) }}
                </option>
            </select>
        </label>
    </div>
</template>
