<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import type { TaskRun } from '@/types/background-tasks';

withDefaults(defineProps<{ run: TaskRun; variant?: 'compact' | 'details' }>(), {
    variant: 'compact',
});
</script>

<template>
    <template v-if="variant === 'details'">
        <p v-if="run.message" class="rounded-lg bg-muted p-3 text-sm">
            {{ run.message }}
        </p>
        <p
            v-if="run.error_message"
            class="rounded-lg border border-destructive/20 bg-destructive/5 p-3 text-sm text-destructive"
        >
            {{ run.error_message }}
        </p>
    </template>
    <template
        v-else-if="
            run.message ||
            run.error_message ||
            run.stale ||
            run.cancel_requested
        "
    >
        <p
            v-if="run.message || run.error_message"
            class="truncate text-xs"
            :class="
                run.error_message ? 'text-destructive' : 'text-muted-foreground'
            "
        >
            {{ run.error_message || run.message }}
        </p>
        <p
            v-if="run.stale || run.cancel_requested"
            class="text-xs text-amber-600 dark:text-amber-300"
        >
            {{
                __(
                    'background_tasks.' +
                        (run.stale ? 'stale' : 'cancel_requested'),
                )
            }}
        </p>
    </template>
</template>
