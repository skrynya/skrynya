<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import type { BackgroundTask, TaskRun } from '@/types/background-tasks';
import TaskCard from './TaskCard.vue';
import TaskSectionHeader from './TaskSectionHeader.vue';
import TaskCatalogFilters from './TaskCatalogFilters.vue';
import { useTaskCatalogFilters } from './useTaskCatalogFilters';

const props = defineProps<{
    tasks: BackgroundTask[];
    busy: boolean;
    formatDate: (value: string | null) => string;
    now: number;
    locale: string;
}>();
defineEmits<{ run: [task: BackgroundTask]; details: [run: TaskRun] }>();
const { category, search, categories, visible } = useTaskCatalogFilters(
    () => props.tasks,
);
</script>

<template>
    <section
        id="scheduled-tasks-section"
        class="overflow-hidden rounded-2xl border border-border bg-card shadow-xs"
    >
        <TaskSectionHeader
            :title="__('background_tasks.catalog')"
            icon="calendar"
            :visible="visible.length"
            :total="tasks.length"
        >
            <TaskCatalogFilters
                v-model:category="category"
                v-model:search="search"
                :categories="categories"
            />
        </TaskSectionHeader>
        <p
            v-if="!visible.length"
            class="p-8 text-center text-sm text-muted-foreground"
        >
            {{ __('background_tasks.no_tasks') }}
        </p>
        <div v-else class="divide-y divide-border">
            <TaskCard
                v-for="task in visible"
                :key="task.key"
                :task="task"
                :busy="busy"
                :format-date="formatDate"
                :now="now"
                :locale="locale"
                @run="$emit('run', $event)"
                @details="$emit('details', $event)"
            />
        </div>
    </section>
</template>
