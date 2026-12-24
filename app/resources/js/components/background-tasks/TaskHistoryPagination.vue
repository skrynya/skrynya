<script setup lang="ts">
import { computed } from 'vue';
import DirectoryPagination from '@/components/directory/DirectoryPagination.vue';
import type {
    TaskHistory,
    TaskHistoryFilter,
    TaskScope,
} from '@/types/background-tasks';
import { taskHistoryPagination } from './taskHistoryPagination';

const props = defineProps<{
    history: TaskHistory;
    scope: TaskScope;
    filters: TaskHistoryFilter;
}>();
const page = computed(() =>
    taskHistoryPagination(props.history, props.scope, props.filters),
);
</script>

<template>
    <div v-if="history.last_page > 1" class="border-t border-border p-4">
        <DirectoryPagination :page="page" preserve-scroll />
    </div>
</template>
