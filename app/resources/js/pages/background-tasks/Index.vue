<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import TaskDirectoryHeader from '@/components/background-tasks/TaskDirectoryHeader.vue';
import TaskOverview from '@/components/background-tasks/TaskOverview.vue';
import TaskCatalogSection from '@/components/background-tasks/TaskCatalogSection.vue';
import TaskHistorySection from '@/components/background-tasks/TaskHistorySection.vue';
import TaskRunDetailsModal from '@/components/background-tasks/TaskRunDetailsModal.vue';
import TaskActionDialog from '@/components/background-tasks/TaskActionDialog.vue';
import { useTaskDirectory } from '@/components/background-tasks/useTaskDirectory';
import { __ } from '@/composables/useTranslation';
import { index } from '@/routes/background-tasks';
import type { TaskDirectoryProps } from '@/types/background-tasks';

const props = defineProps<TaskDirectoryProps>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'background_tasks', href: index() }] },
});
const {
    locale,
    clock,
    hasActive,
    scheduled,
    open,
    busy,
    error,
    parameters,
    fields,
    supported,
    choose,
    submit,
    actionName,
    actionLabel,
    selectedRun,
    detailsOpen,
    showDetails,
    refresh,
    filter,
    selectMetric,
    formatDate,
} = useTaskDirectory(props);
</script>

<template>
    <div
        class="mx-auto w-full max-w-[96rem] space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
    >
        <Head :title="__('background_tasks.title')" />
        <TaskDirectoryHeader
            :scope="scope"
            :available-scopes="availableScopes"
            :organization-name="organizationName"
            :has-active="hasActive"
            @refresh="refresh"
        />
        <TaskOverview
            :scheduled="scheduled"
            :stats="stats"
            @select="selectMetric"
        />
        <TaskCatalogSection
            :key="scope.type + scope.id"
            :tasks="tasks"
            :busy="busy"
            :format-date="formatDate"
            :now="clock"
            :locale="locale"
            @run="choose({ type: 'run', task: $event })"
            @details="showDetails"
        />
        <TaskHistorySection
            :tasks="tasks"
            :history="history"
            :scope="scope"
            :filters="filters"
            :busy="busy"
            :format-date="formatDate"
            :now="clock"
            @filter="filter"
            @details="showDetails"
            @retry="choose({ type: 'retry', run: $event })"
            @cancel="choose({ type: 'cancel', run: $event })"
        />
        <TaskRunDetailsModal
            v-model:open="detailsOpen"
            :run="selectedRun"
            :format-date="formatDate"
        />
        <TaskActionDialog
            v-model:open="open"
            v-model:parameters="parameters"
            :action-label="actionLabel"
            :action-name="actionName"
            :busy="busy"
            :supported="supported"
            :fields="fields"
            :icon-copy="iconCopy"
            :error="error"
            @submit="submit"
        />
    </div>
</template>
