<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';

defineProps<{
    stages: readonly { key: string; label: string; icon: string }[];
    current: number;
    label: string;
}>();
</script>

<template>
    <ol class="mb-3 flex list-none p-0 sm:mb-12" :aria-label="label">
        <li
            v-for="(stage, index) in stages"
            :key="stage.key"
            class="relative flex min-w-0 flex-1 flex-col items-center gap-2 text-center text-xs text-muted-foreground after:absolute after:top-3.5 after:left-[calc(50%+1.125rem)] after:w-[calc(100%-2.25rem)] after:border-t after:border-border last:after:hidden"
            :aria-current="current === index ? 'step' : undefined"
            :class="
                current === index
                    ? 'font-semibold text-blue-800 dark:text-blue-300'
                    : ''
            "
        >
            <span
                aria-hidden="true"
                class="grid size-7 place-items-center rounded-full border border-border font-semibold"
                :class="
                    current === index
                        ? 'border-blue-800 bg-blue-800 text-white dark:border-blue-300 dark:bg-blue-300 dark:text-gray-900'
                        : index < current
                          ? 'border-blue-200 bg-blue-50 text-blue-800 dark:border-blue-800 dark:bg-blue-950 dark:text-blue-200'
                          : ''
                "
            >
                <DynamicIcon
                    :name="stage.icon"
                    v-if="stage.icon"
                    class="size-4"
                />
                <template v-else>{{ index + 1 }}</template>
            </span>
            <span class="sr-only sm:not-sr-only">{{ stage.label }}</span>
        </li>
    </ol>
    <p
        class="mb-8 text-center text-xs text-muted-foreground sm:hidden"
        aria-hidden="true"
    >
        {{ current + 1 }}/{{ stages.length }} · {{ stages[current]?.label }}
    </p>
</template>
