<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import type { TaskRun } from '@/types/background-tasks';
import TaskRunMessages from './TaskRunMessages.vue';
import TaskStatusBadge from './TaskStatusBadge.vue';
import { runTimingMetrics } from './taskPresentation';

const props = defineProps<{
    run: TaskRun;
    formatDate: (value: string | null) => string;
}>();

const metrics = computed(() =>
    runTimingMetrics(
        props.run,
        props.formatDate,
        __('background_tasks.seconds'),
    ),
);
const result = computed(() => {
    const value = props.run.result;
    return value && Object.keys(value).length
        ? JSON.stringify(value, null, 2)
        : null;
});
</script>

<template>
    <div class="min-h-0 space-y-4 overflow-y-auto p-5">
        <div class="flex items-center gap-2">
            <TaskStatusBadge :status="run.status" />
            <span class="text-xs text-muted-foreground">
                {{ __('background_tasks.trigger.' + run.trigger) }}
            </span>
        </div>
        <dl
            class="grid grid-cols-2 gap-3 rounded-lg border border-border bg-muted/30 p-4 text-sm"
        >
            <div v-for="metric in metrics" :key="metric.key">
                <dt class="text-xs text-muted-foreground">
                    {{ __('background_tasks.' + metric.key) }}
                </dt>
                <dd class="font-medium">{{ metric.value }}</dd>
            </div>
        </dl>
        <TaskRunMessages :run="run" variant="details" />
        <section v-if="result">
            <h3 class="mb-2 text-sm font-semibold">
                {{ __('background_tasks.result') }}
            </h3>
            <pre
                class="max-h-64 overflow-auto rounded-lg bg-muted p-3 text-xs"
                >{{ result }}</pre>
        </section>
    </div>
</template>
