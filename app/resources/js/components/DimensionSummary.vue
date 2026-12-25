<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import { dimensionAxes, type DimensionValue } from '@/types/measurements';

const props = defineProps<{ value: DimensionValue | null }>();
const text = computed(() => {
    if (!props.value) return null;
    const parts = dimensionAxes
        .map((axis) => props.value?.[axis])
        .filter((part) => part != null && part !== '');
    return parts.length
        ? parts.join(' × ') + ' ' + __('measurements.units.' + props.value.unit)
        : null;
});
</script>

<template>
    <span
        v-if="text"
        class="inline-flex items-center gap-2 text-sm text-muted-foreground"
    >
        <DynamicIcon name="ruler" class="size-4 shrink-0" />
        {{ __('measurements.dimensions') }}: {{ text }}
    </span>
</template>
