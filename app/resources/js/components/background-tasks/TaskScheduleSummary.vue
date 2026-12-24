<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import { duration } from './taskPresentation';
import type { BackgroundTask } from '@/types/background-tasks';

const props = defineProps<{
    task: BackgroundTask;
    formatDate: (value: string | null) => string;
}>();

const metrics = computed(() => [
    {
        key: 'last_run',
        value: props.formatDate(props.task.latest_run?.created_at ?? null),
    },
    {
        key: 'duration',
        value: duration(
            props.task.latest_run?.duration_ms ?? null,
            __('background_tasks.seconds'),
        ),
    },
    { key: 'next_run', value: props.formatDate(props.task.next_run_at) },
]);
</script>

<template>
    <div class="space-y-1.5">
        <details v-if="task.schedule" class="text-xs text-muted-foreground">
            <summary class="cursor-pointer">
                {{ __('background_tasks.schedule') }}
                <code v-if="task.schedule_type === 'cron'" class="font-mono">{{
                    task.schedule
                }}</code>
            </summary>
            <pre
                class="mt-1 max-w-full overflow-x-auto rounded-md bg-muted p-2 font-mono text-xs whitespace-pre-wrap"
                >{{ task.schedule }}</pre>
        </details>
        <div
            class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground"
        >
            <span v-for="metric in metrics" :key="metric.key">
                {{ __('background_tasks.' + metric.key) }}:
                <strong>{{ metric.value }}</strong>
            </span>
        </div>
    </div>
</template>
