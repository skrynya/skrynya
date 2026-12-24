<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { DialogClose } from 'reka-ui';
import { cn } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';

const props = withDefaults(defineProps<{
    class?: HTMLAttributes['class'];
    showCloseButton?: boolean;
    showEscHint?: boolean;
}>(), {
    showCloseButton: false,
    showEscHint: true,
});
</script>

<template>
    <div
        data-slot="dialog-footer"
        :class="cn('flex flex-wrap items-center justify-end gap-2', props.class)"
    >
        <div v-if="showEscHint" class="mr-auto hidden items-center gap-1.5 text-xs text-gray-400 select-none sm:inline-flex dark:text-gray-500">
            <kbd class="rounded border border-gray-200 bg-white px-1.5 py-0.5 font-mono text-[10px] text-gray-500 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">ESC</kbd>
            <span>{{ __('common_ui.close') }}</span>
        </div>
        <div class="flex w-full flex-wrap items-center justify-end gap-2 sm:w-auto [&>*]:min-w-0 [&>*]:flex-1 sm:[&>*]:flex-none">
            <slot />
            <DialogClose v-if="showCloseButton" as-child>
                <Button variant="outline">{{ __('common_ui.close') }}</Button>
            </DialogClose>
        </div>
    </div>
</template>
