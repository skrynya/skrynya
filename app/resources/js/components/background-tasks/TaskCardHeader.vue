<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import type { BackgroundTask } from '@/types/background-tasks';
import TaskStatusBadge from './TaskStatusBadge.vue';
import { relativeNextRun } from './taskPresentation';

const props = defineProps<{
    task: BackgroundTask;
    formatDate: (value: string | null) => string;
    now: number;
    locale: string;
}>();

const next = computed(() =>
    relativeNextRun(props.task.next_run_at, props.locale, props.now),
);
</script>

<template>
    <header class="space-y-1.5">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-sm font-bold text-card-foreground">
                {{ task.name }}
            </h3>
            <Badge variant="outline" class="rounded-md bg-muted/70 font-mono">
                {{
                    task.schedule_type?.toUpperCase() ??
                    __('background_tasks.manual_only')
                }}
            </Badge>
            <Badge
                v-if="next"
                variant="outline"
                class="border-emerald-400/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"
                :title="formatDate(task.next_run_at)"
            >
                <DynamicIcon name="clock" class="size-3" />
                {{ next }}
            </Badge>
            <TaskStatusBadge
                v-if="task.latest_run"
                :status="task.latest_run.status"
            />
        </div>
        <p class="text-xs text-muted-foreground">{{ task.description }}</p>
    </header>
</template>
