<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import type {
    BackgroundTask,
    TaskHistory,
    TaskHistoryFilter,
    TaskRun,
    TaskScope,
    TaskStatus,
} from '@/types/background-tasks';
import TaskSectionHeader from './TaskSectionHeader.vue';
import TaskHistoryFilters from './TaskHistoryFilters.vue';
import TaskHistoryPagination from './TaskHistoryPagination.vue';
import TaskHistoryRow from './TaskHistoryRow.vue';

defineProps<{
    tasks: BackgroundTask[];
    history: TaskHistory;
    scope: TaskScope;
    filters: TaskHistoryFilter;
    busy: boolean;
    formatDate: (value: string | null) => string;
    now: number;
}>();
defineEmits<{
    filter: [key: string | null, status: TaskStatus | null];
    details: [run: TaskRun];
    retry: [run: TaskRun];
    cancel: [run: TaskRun];
}>();
</script>

<template>
    <section
        id="task-history-section"
        class="overflow-hidden rounded-2xl border border-border bg-card shadow-xs"
    >
        <TaskSectionHeader
            :title="__('background_tasks.history')"
            icon="activity"
            icon-class="text-amber-500"
            :visible="history.data.length"
            :total="history.total"
        >
            <TaskHistoryFilters
                :tasks="tasks"
                :filters="filters"
                @filter="(key, status) => $emit('filter', key, status)"
            />
        </TaskSectionHeader>
        <p
            v-if="!history.data.length"
            class="p-8 text-center text-sm text-muted-foreground"
        >
            {{
                filters.key || filters.status
                    ? __('background_tasks.no_history_filtered')
                    : __('background_tasks.no_history')
            }}
        </p>
        <div v-else class="divide-y divide-border">
            <TaskHistoryRow
                v-for="run in history.data"
                :key="run.id"
                :run="run"
                :busy="busy"
                :format-date="formatDate"
                :now="now"
                @details="$emit('details', $event)"
                @retry="$emit('retry', $event)"
                @cancel="$emit('cancel', $event)"
            />
        </div>
        <TaskHistoryPagination
            :history="history"
            :scope="scope"
            :filters="filters"
        />
    </section>
</template>
