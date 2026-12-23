<script setup lang="ts">
import { useTemplateRef } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

type Props = {
    title?: string;
    description?: string;
    variant?: 'default' | 'small' | 'auth';
    focusable?: boolean;
    descriptionClass?: HTMLAttributes['class'];
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
    focusable: false,
});

const heading = useTemplateRef<HTMLElement>('heading');

defineExpose({
    focus: (options?: FocusOptions) => heading.value?.focus(options),
});
</script>

<template>
    <header
        :class="
            variant === 'auth'
                ? 'mb-6'
                : variant === 'small'
                  ? ''
                  : 'mb-8 space-y-0.5'
        "
    >
        <component
            :is="variant === 'auth' ? 'h1' : 'h2'"
            v-if="title || variant !== 'auth'"
            ref="heading"
            :tabindex="focusable ? -1 : undefined"
            :class="
                cn(
                    variant === 'auth'
                        ? 'text-3xl font-bold tracking-tight'
                        : variant === 'small'
                          ? 'mb-0.5 text-base font-medium'
                          : 'text-xl font-semibold tracking-tight',
                    focusable && 'outline-none',
                )
            "
        >
            {{ title }}
        </component>
        <p
            v-if="description"
            :class="
                cn(
                    'text-sm text-muted-foreground',
                    variant === 'auth' && 'mt-1',
                    descriptionClass,
                )
            "
        >
            {{ description }}
        </p>
    </header>
</template>
