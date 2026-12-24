<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import type { TaskRun } from '@/types/background-tasks';
import TaskStatusBadge from './TaskStatusBadge.vue';
import { runDuration } from './taskPresentation';

const props = defineProps<{ run: TaskRun; now: number }>();
const elapsed = computed(() =>
    runDuration(props.run, props.now, __('background_tasks.seconds')),
);
</script>

<template>
    <header class="flex flex-wrap items-center gap-2">
        <h3 class="text-sm font-semibold text-card-foreground">
            {{ run.name }}
        </h3>
        <TaskStatusBadge :status="run.status" />
        <span class="font-mono text-[11px] text-muted-foreground"
            >#{{ run.id }}</span
        >
        <span class="text-xs text-muted-foreground">{{ elapsed }}</span>
    </header>
</template>
