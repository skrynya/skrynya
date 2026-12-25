<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';

defineProps<{
    title: string;
    icon: string;
    count?: number;
    aligned?: boolean;
}>();
</script>

<template>
    <header
        class="mb-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2"
        :class="{ 'min-h-9': aligned }"
    >
        <h2
            class="flex min-w-0 items-center gap-2 text-xl font-bold text-gray-800 dark:text-gray-100"
        >
            <DynamicIcon :name="icon" class="size-5 shrink-0 text-gray-400" />
            {{ title }}
            <span
                v-if="count !== undefined"
                class="rounded-full bg-gray-200 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-700 dark:text-gray-300"
                >{{ count }}</span
            >
        </h2>
        <slot name="actions" />
    </header>
</template>
