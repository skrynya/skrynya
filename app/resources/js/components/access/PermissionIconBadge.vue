<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { PermissionTone } from '@/types/access';

const props = withDefaults(
    defineProps<{
        icon: string;
        tone?: PermissionTone | 'brand';
        compact?: boolean;
    }>(),
    { tone: 'neutral' },
);

const backgrounds: Record<PermissionTone | 'brand', string> = {
    brand: 'bg-primary text-primary-foreground',
    neutral: 'bg-gray-600 text-white dark:bg-gray-400 dark:text-gray-900',
    sky: 'bg-info text-info-foreground',
    emerald: 'bg-success text-success-foreground',
    amber: 'bg-warning text-warning-foreground',
    red: 'bg-destructive text-destructive-foreground',
    violet: 'bg-violet-700 text-white dark:bg-violet-400 dark:text-gray-900',
    indigo: 'bg-indigo-700 text-white dark:bg-indigo-400 dark:text-gray-900',
};
const background = computed(
    () => backgrounds[props.tone] ?? backgrounds.neutral,
);
</script>
<template>
    <span
        aria-hidden="true"
        class="inline-flex shrink-0 items-center justify-center rounded-lg"
        :class="[background, compact ? 'size-6' : 'size-8']"
    >
        <DynamicIcon :name="icon" :class="compact ? 'size-3.5' : 'size-4'" />
    </span>
</template>
