<script setup lang="ts">
import { computed } from 'vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { __ } from '@/composables/useTranslation';
import type {
    BackgroundTask,
    TaskHistoryFilter,
    TaskStatus,
} from '@/types/background-tasks';
import { taskStatuses } from './taskPresentation';
import TaskFilterTabs from './TaskFilterTabs.vue';

const props = defineProps<{
    tasks: BackgroundTask[];
    filters: TaskHistoryFilter;
}>();
const emit = defineEmits<{
    filter: [key: string | null, status: TaskStatus | null];
}>();
const tabs = computed(() => [
    { key: 'all', label: __('background_tasks.all') },
    ...taskStatuses.map((key) => ({
        key,
        label: __('background_tasks.status.' + key),
    })),
]);

function setStatus(value: string) {
    if (value === 'all') emit('filter', props.filters.key, null);
    else {
        const status = taskStatuses.find((status) => status === value);
        if (status) emit('filter', props.filters.key, status);
    }
}
function setTask(value: unknown) {
    if (value === 'all') emit('filter', null, props.filters.status);
    else if (
        typeof value === 'string' &&
        props.tasks.some((task) => task.key === value)
    )
        emit('filter', value, props.filters.status);
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <TaskFilterTabs
            :model-value="filters.status ?? 'all'"
            :options="tabs"
            @update:model-value="setStatus"
        />
        <Select
            :model-value="filters.key ?? 'all'"
            @update:model-value="setTask"
        >
            <SelectTrigger
                class="h-9 w-full sm:w-48"
                :aria-label="__('background_tasks.task_type')"
            >
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="all">{{
                    __('background_tasks.all_types')
                }}</SelectItem>
                <SelectItem
                    v-for="task in tasks"
                    :key="task.key"
                    :value="task.key"
                    >{{ task.name }}</SelectItem
                >
            </SelectContent>
        </Select>
    </div>
</template>
