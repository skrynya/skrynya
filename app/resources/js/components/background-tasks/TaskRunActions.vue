<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import type { TaskRun } from '@/types/background-tasks';

const props = defineProps<{ run: TaskRun; busy: boolean }>();
const emit = defineEmits<{
    details: [run: TaskRun];
    retry: [run: TaskRun];
    cancel: [run: TaskRun];
}>();
const actions = computed(() =>
    [
        {
            key: 'details',
            visible: true,
            icon: 'eye',
            disabled: false,
            label: 'details',
            execute: () => emit('details', props.run),
        },
        {
            key: 'retry',
            visible: props.run.can_retry,
            disabled: props.busy,
            label: 'retry',
            execute: () => emit('retry', props.run),
        },
        {
            key: 'cancel',
            visible: props.run.can_cancel,
            disabled: props.busy,
            label: 'cancel_run',
            execute: () => emit('cancel', props.run),
        },
    ].filter((action) => action.visible),
);
</script>

<template>
    <div
        class="flex shrink-0 flex-wrap items-center gap-2 self-start sm:self-center"
    >
        <Button
            v-for="action in actions"
            :key="action.key"
            type="button"
            variant="outline"
            size="sm"
            :disabled="action.disabled"
            @click="action.execute"
        >
            <DynamicIcon v-if="action.icon" :name="action.icon" />
            {{ __('background_tasks.' + action.label) }}
        </Button>
    </div>
</template>
