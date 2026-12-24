<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import type { BackgroundTask, TaskRun } from '@/types/background-tasks';

const props = defineProps<{ task: BackgroundTask; busy: boolean }>();
defineEmits<{ run: [task: BackgroundTask]; details: [run: TaskRun] }>();
const active = computed(() =>
    ['running', 'queued'].includes(props.task.latest_run?.status ?? ''),
);
</script>

<template>
    <div class="flex shrink-0 items-center gap-2 self-start lg:self-center">
        <Button
            v-if="task.latest_run"
            variant="outline"
            size="sm"
            @click="$emit('details', task.latest_run)"
        >
            <DynamicIcon name="eye" />
            {{ __('background_tasks.details') }}
        </Button>
        <Button
            v-if="task.can_run"
            size="sm"
            :disabled="busy || active"
            @click="$emit('run', task)"
        >
            <DynamicIcon name="play" />
            {{ __('background_tasks.run') }}
        </Button>
    </div>
</template>
