<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import type { TaskRun } from '@/types/background-tasks';

defineProps<{ run: TaskRun }>();
defineEmits<{ details: [run: TaskRun] }>();
</script>

<template>
    <div
        v-if="run.error_message"
        class="flex items-center justify-between gap-2 rounded-lg border border-destructive/20 bg-destructive/5 p-2 text-xs text-destructive"
    >
        <span class="truncate">{{ run.error_message }}</span>
        <Button
            variant="link"
            size="auto"
            class="p-0 text-xs font-normal text-destructive underline underline-offset-0"
            type="button"
            @click="$emit('details', run)"
        >
            {{ __('background_tasks.details') }}
        </Button>
    </div>
</template>
