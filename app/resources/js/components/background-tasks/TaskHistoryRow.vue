<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { TaskRun } from '@/types/background-tasks';
import TaskRunHeader from './TaskRunHeader.vue';
import TaskRunProgress from './TaskRunProgress.vue';
import TaskRunMessages from './TaskRunMessages.vue';
import TaskRunActions from './TaskRunActions.vue';

defineProps<{
    run: TaskRun;
    busy: boolean;
    formatDate: (value: string | null) => string;
    now: number;
}>();
defineEmits<{
    details: [run: TaskRun];
    retry: [run: TaskRun];
    cancel: [run: TaskRun];
}>();
</script>

<template>
    <article
        class="flex flex-col gap-3 p-4 transition hover:bg-muted/25 sm:flex-row sm:items-center sm:justify-between"
    >
        <div class="flex min-w-0 flex-1 items-start gap-3">
            <span
                class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-tint/15 text-brand"
            >
                <DynamicIcon :name="run.icon" class="size-5" />
            </span>
            <div class="min-w-0 flex-1 space-y-1.5">
                <TaskRunHeader :run="run" :now="now" />
                <TaskRunProgress :run="run" />
                <TaskRunMessages :run="run" />
                <p class="flex flex-wrap gap-x-4 text-xs text-muted-foreground">
                    <span>{{ formatDate(run.created_at) }}</span>
                    <span>{{
                        __('background_tasks.trigger.' + run.trigger)
                    }}</span>
                </p>
            </div>
        </div>
        <TaskRunActions
            :run="run"
            :busy="busy"
            @details="$emit('details', $event)"
            @retry="$emit('retry', $event)"
            @cancel="$emit('cancel', $event)"
        />
    </article>
</template>
