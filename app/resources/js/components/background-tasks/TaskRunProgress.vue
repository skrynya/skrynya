<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import type { TaskRun } from '@/types/background-tasks';

defineProps<{ run: TaskRun }>();
</script>

<template>
    <div
        v-if="run.progress_total && run.progress_percent !== null"
        class="max-w-md space-y-1"
    >
        <div
            class="flex justify-between text-[11px] text-muted-foreground tabular-nums"
        >
            <span>{{ __('background_tasks.progress') }}</span>
            <span
                >{{ run.progress_current }} / {{ run.progress_total }} ({{
                    run.progress_percent
                }}%)</span
            >
        </div>
        <progress
            :value="run.progress_percent"
            max="100"
            :aria-label="__('background_tasks.progress')"
            class="h-1.5 w-full accent-primary"
        />
    </div>
</template>
