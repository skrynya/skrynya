<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { SystemInfoTone } from '@/types/system-info';

defineProps<{ value: string; tone: SystemInfoTone }>();

const styles = {
    success: {
        icon: 'circle-check',
        class: 'border-success/20 bg-success/10 text-success-text',
    },
    warning: {
        icon: 'alert-triangle',
        class: 'border-warning/20 bg-warning/10 text-warning-text',
    },
    error: {
        icon: 'circle-x',
        class: 'border-error/20 bg-error/10 text-error-text',
    },
    neutral: {
        icon: 'minus-circle',
        class: 'border-border bg-muted text-muted-foreground',
    },
};
</script>

<template>
    <span
        class="inline-flex max-w-full items-center gap-1.5 rounded-full border px-2 py-0.5 text-xs font-medium"
        :class="styles[tone].class"
    >
        <DynamicIcon :name="styles[tone].icon" class="size-3.5 shrink-0" />
        <span class="min-w-0 break-words">{{ value }}</span>
    </span>
</template>
