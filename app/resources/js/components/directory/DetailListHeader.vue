<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';

defineProps<{ title: string; icon: string; count?: number }>();
</script>

<template>
    <h2
        class="mb-4 flex items-center gap-2 text-xl font-bold text-gray-800 dark:text-gray-100"
    >
        <DynamicIcon :name="icon" class="size-5 shrink-0 text-gray-400" />
        {{ title }}
        <span
            v-if="count !== undefined"
            class="rounded-full bg-gray-200 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-700 dark:text-gray-300"
            >{{ count }}</span
        >
    </h2>
</template>
