<script setup lang="ts">
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { TaskStatus } from '@/types/background-tasks';

defineProps<{
    scheduled: number;
    stats: Record<TaskStatus | 'tasks', number>;
}>();
defineEmits<{
    select: [target: 'scheduled' | 'running' | 'completed' | 'failed'];
}>();
const metrics = [
    { key: 'scheduled', icon: 'calendar', color: 'text-brand' },
    {
        key: 'running',
        icon: 'activity',
        color: 'text-blue-600 dark:text-blue-400',
    },
    {
        key: 'completed',
        icon: 'check',
        color: 'text-emerald-600 dark:text-emerald-400',
    },
    {
        key: 'failed',
        icon: 'alert-circle',
        color: 'text-rose-600 dark:text-rose-400',
    },
] as const;
</script>

<template>
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <Button
            v-for="metric in metrics"
            :key="metric.key"
            type="button"
            variant="card"
            size="auto"
            @click="$emit('select', metric.key)"
        >
            <span
                class="flex items-center justify-between gap-2 text-xs font-semibold tracking-wide uppercase"
                :class="metric.color"
            >
                {{
                    metric.key === 'scheduled'
                        ? __('background_tasks.scheduled')
                        : __('background_tasks.status.' + metric.key)
                }}
                <DynamicIcon :name="metric.icon" class="size-4" />
            </span>
            <span class="flex flex-wrap items-baseline justify-between gap-1">
                <strong
                    class="text-2xl font-bold tabular-nums"
                    :class="metric.color"
                    >{{
                        metric.key === 'scheduled'
                            ? scheduled
                            : stats[metric.key]
                    }}</strong
                >
                <span
                    class="text-[11px] text-muted-foreground group-hover:underline"
                    >{{ __('background_tasks.view_list') }} →</span
                >
            </span>
        </Button>
    </div>
</template>
