<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import type { TaskStatus } from '@/types/background-tasks';

defineProps<{ status: TaskStatus }>();
const colors: Record<TaskStatus, string> = {
    queued: 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-100',
    running: 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-200',
    completed:
        'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-200',
    failed: 'bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-200',
    cancelled:
        'bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-200',
};
</script>

<template>
    <Badge variant="outline" :class="colors[status]">
        {{ __('background_tasks.status.' + status) }}
    </Badge>
</template>
