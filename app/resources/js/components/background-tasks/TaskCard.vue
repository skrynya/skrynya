<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import TaskCardHeader from './TaskCardHeader.vue';
import TaskScheduleSummary from './TaskScheduleSummary.vue';
import TaskCardError from './TaskCardError.vue';
import TaskCardActions from './TaskCardActions.vue';
import type { BackgroundTask, TaskRun } from '@/types/background-tasks';

const props = defineProps<{
    task: BackgroundTask;
    busy: boolean;
    formatDate: (value: string | null) => string;
    now: number;
    locale: string;
}>();
defineEmits<{ run: [task: BackgroundTask]; details: [run: TaskRun] }>();
const color = computed(() =>
    props.task.color && /^#[0-9a-f]{6}$/i.test(props.task.color)
        ? props.task.color
        : undefined,
);
</script>

<template>
    <article
        class="flex flex-col gap-4 p-4 transition hover:bg-muted/25 sm:p-5 lg:flex-row lg:items-center"
    >
        <div class="flex min-w-0 flex-1 items-start gap-3.5">
            <span
                class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-tint/15 text-brand shadow-xs"
                :style="
                    color ? { color, backgroundColor: color + '20' } : undefined
                "
            >
                <DynamicIcon :name="task.icon" class="size-6" />
            </span>
            <div class="min-w-0 flex-1 space-y-1.5">
                <TaskCardHeader
                    :task="task"
                    :format-date="formatDate"
                    :now="now"
                    :locale="locale"
                />
                <TaskScheduleSummary :task="task" :format-date="formatDate" />
                <TaskCardError
                    v-if="task.latest_run"
                    :run="task.latest_run"
                    @details="$emit('details', $event)"
                />
            </div>
        </div>
        <TaskCardActions
            :task="task"
            :busy="busy"
            @details="$emit('details', $event)"
            @run="$emit('run', $event)"
        />
    </article>
</template>
