<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { DialogContentEmits, DialogContentProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import {
    DialogClose,
    DialogContent,
    DialogPortal,
    useForwardPropsEmits,
} from 'reka-ui';
import { cn } from '@/lib/utils';
import DialogOverlay from './DialogOverlay.vue';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<DialogContentProps & {
        class?: HTMLAttributes['class'];
        showCloseButton?: boolean;
        showEscBadge?: boolean;
        closeDisabled?: boolean;
        preventOutside?: boolean;
    }>(),
    {
        showCloseButton: true,
        showEscBadge: true,
        closeDisabled: false,
        preventOutside: false,
    },
);
const emits = defineEmits<DialogContentEmits>();
const delegatedProps = reactiveOmit(
    props, 'class', 'showCloseButton', 'showEscBadge', 'closeDisabled', 'preventOutside',
);
const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
    <DialogPortal>
        <DialogOverlay />
        <DialogContent
            data-slot="dialog-content"
            v-bind="{ ...$attrs, ...forwarded }"
            :class="cn(
                'theme-workspace fixed top-1/2 left-1/2 z-50 grid w-full min-w-0 max-w-[calc(100%-2rem)] max-h-[90dvh] -translate-x-1/2 -translate-y-1/2 grid-cols-1 gap-4 overflow-y-auto rounded-xl border border-border bg-card p-6 text-card-foreground shadow-lg duration-200 sm:max-w-lg data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 [&>*]:min-w-0',
                props.class,
            )"
            @escape-key-down="closeDisabled && $event.preventDefault()"
            @interact-outside="(closeDisabled || preventOutside) && $event.preventDefault()"
        >
            <slot />
            <div
                v-if="showEscBadge || showCloseButton"
                class="absolute top-4 right-4 z-10 flex items-center gap-2 sm:top-5 sm:right-5"
            >
                <DialogClose
                    v-if="showEscBadge"
                    type="button"
                    tabindex="-1"
                    :disabled="closeDisabled"
                    :aria-label="__('common_ui.close')"
                    class="hidden cursor-pointer items-center rounded border border-gray-200 bg-white px-1.5 py-0.5 font-mono text-[10px] font-medium text-gray-400 shadow-xs transition-colors select-none hover:border-gray-300 hover:text-gray-600 disabled:cursor-not-allowed disabled:opacity-50 sm:inline-flex dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400"
                >ESC</DialogClose>
                <DialogClose
                    v-if="showCloseButton"
                    data-slot="dialog-close"
                    type="button"
                    :disabled="closeDisabled"
                    class="rounded p-0.5 text-muted-foreground opacity-80 transition-opacity hover:opacity-100 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-40"
                >
                    <DynamicIcon name="x" class="size-4" />
                    <span class="sr-only">{{ __('common_ui.close') }}</span>
                </DialogClose>
            </div>
        </DialogContent>
    </DialogPortal>
</template>
