<script setup lang="ts">
import DetailListHeader from './DetailListHeader.vue';
import DirectoryPagination from './DirectoryPagination.vue';
import type { DirectoryPage } from '@/types/ui';

defineProps<{
    title: string;
    icon: string;
    count?: number;
    empty?: boolean;
    emptyLabel: string;
    page?: DirectoryPage;
    previous: string;
    next: string;
    pageLabel: string;
}>();
</script>

<template>
    <section
        class="min-w-0 border-t border-gray-200 pt-6 dark:border-gray-700/60"
    >
        <DetailListHeader :title="title" :icon="icon" :count="count" />
        <p
            v-if="empty"
            class="rounded-xl border border-gray-200 bg-white p-5 text-sm text-gray-500 dark:border-gray-700/60 dark:bg-gray-800 dark:text-gray-400"
        >
            {{ emptyLabel }}
        </p>
        <ul v-else class="flex flex-col gap-2">
            <slot />
        </ul>
        <DirectoryPagination
            v-if="page"
            :page="page"
            :previous="previous"
            :next="next"
            :page-label="pageLabel"
            compact
            preserve-scroll
        />
    </section>
</template>
