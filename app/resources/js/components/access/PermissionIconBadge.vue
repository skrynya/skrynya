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
    brand: 'bg-brand',
    neutral: 'bg-gray-600 dark:bg-gray-400',
    sky: 'bg-sky-700 dark:bg-sky-400',
    emerald: 'bg-emerald-700 dark:bg-emerald-400',
    amber: 'bg-amber-700 dark:bg-amber-400',
    red: 'bg-red-700 dark:bg-red-400',
    violet: 'bg-violet-700 dark:bg-violet-400',
    indigo: 'bg-indigo-700 dark:bg-indigo-400',
};
const background = computed(
    () => backgrounds[props.tone] ?? backgrounds.neutral,
);
</script>
<template>
    <span
        aria-hidden="true"
        class="inline-flex shrink-0 items-center justify-center rounded-lg text-white dark:text-gray-900"
        :class="[background, compact ? 'size-6' : 'size-8']"
    >
        <DynamicIcon :name="icon" :class="compact ? 'size-3.5' : 'size-4'" />
    </span>
</template>
