<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import type { QuarterTurn, SpatialPose } from '@/types/spatial';

defineProps<{ pose: SpatialPose }>();
const emit = defineEmits<{ patch: [next: Partial<SpatialPose>] }>();

const coordinates = [
    { key: 'x', label: 'x', max: 100, step: '.01', scale: 100 },
    { key: 'z', label: 'z', max: 100, step: '.01', scale: 100 },
    { key: 'yMm', label: 'y_mm', max: 10000, step: '1', scale: 1 },
] as const;
function number(event: Event) {
    return Number((event.target as HTMLInputElement).value);
}
function changeCoordinate(field: (typeof coordinates)[number], event: Event) {
    emit('patch', {
        [field.key]: Math.round(
            Math.max(0, Math.min(field.max, number(event))) * field.scale,
        ),
    });
}
</script>
<template>
    <div class="grid gap-3 sm:grid-cols-2">
        <label
            v-for="field in coordinates"
            :key="field.key"
            class="text-xs text-muted-foreground"
        >
            {{ __('equipment.' + field.label) }}
            <input
                type="number"
                min="0"
                :max="field.max"
                :step="field.step"
                :value="(pose[field.key] ?? 0) / field.scale"
                class="mt-1 w-full rounded border bg-background p-2 text-sm text-foreground"
                @input="changeCoordinate(field, $event)"
            />
        </label>
        <label
            v-for="axis in ['yaw', 'pitch'] as const"
            :key="axis"
            class="text-xs text-muted-foreground"
        >
            {{ __('equipment.' + axis) }}
            <select
                :value="pose[axis] ?? 0"
                class="mt-1 w-full rounded border bg-background p-2 text-sm text-foreground"
                @change="
                    emit('patch', { [axis]: number($event) as QuarterTurn })
                "
            >
                <option
                    v-for="rotation in [0, 90, 180, 270]"
                    :key="rotation"
                    :value="rotation"
                >
                    {{ rotation }}°
                </option>
            </select>
        </label>
    </div>
</template>
