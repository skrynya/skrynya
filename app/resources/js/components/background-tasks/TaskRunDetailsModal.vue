<script setup lang="ts">
import { Dialog, DialogContent, DialogFooter } from '@/components/ui/dialog';
import DialogHeading from '@/components/ui/dialog/DialogHeading.vue';
import type { TaskRun } from '@/types/background-tasks';
import TaskRunDetailsContent from './TaskRunDetailsContent.vue';

defineProps<{
    run: TaskRun | null;
    formatDate: (value: string | null) => string;
}>();

const open = defineModel<boolean>('open', { required: true });
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            v-if="run"
            class="flex flex-col gap-0 overflow-hidden p-0 sm:max-w-2xl"
        >
            <header class="shrink-0 border-b border-border p-5">
                <DialogHeading
                    :title="run.name"
                    :description="'#' + run.id"
                    :icon="run.icon"
                />
            </header>
            <TaskRunDetailsContent :run="run" :format-date="formatDate" />
            <DialogFooter
                class="shrink-0 border-t border-border bg-muted/30 p-4"
                show-close-button
            />
        </DialogContent>
    </Dialog>
</template>
