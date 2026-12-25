<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import type { TaskStatus } from '@/types/background-tasks';

defineProps<{ status: TaskStatus }>();
const colors: Record<TaskStatus, string> = {
    queued: 'bg-muted text-muted-foreground',
    running: 'bg-info/10 text-info-text',
    completed: 'bg-success/10 text-success-text',
    failed: 'bg-error/10 text-error-text',
    cancelled: 'bg-warning/10 text-warning-text',
};
</script>

<template>
    <Badge variant="outline" :class="colors[status]">
        {{ __('background_tasks.status.' + status) }}
    </Badge>
</template>
