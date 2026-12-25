<script setup lang="ts">
import DetailListHeader from './DetailListHeader.vue';
import DirectoryPagination from './DirectoryPagination.vue';
import type { DirectoryPage } from '@/types/ui';

defineProps<{
    title: string;
    embedded?: boolean;
    grid?: boolean;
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
        class="min-w-0"
        :class="{
            'border-t border-gray-200 pt-6 dark:border-gray-700/60': !embedded,
        }"
    >
        <slot name="header">
            <DetailListHeader
                :title="title"
                :icon="icon"
                :count="count"
                :aligned="embedded"
            >
                <template #actions><slot name="actions" /></template>
            </DetailListHeader>
        </slot>
        <slot name="content">
            <slot v-if="empty" name="empty">
                <p
                    class="rounded-xl border border-gray-200 bg-white p-5 text-sm text-gray-500 dark:border-gray-700/60 dark:bg-gray-800 dark:text-gray-400"
                >
                    {{ emptyLabel }}
                </p>
            </slot>
            <ul
                v-else
                :class="
                    grid
                        ? 'grid grid-cols-1 gap-3 @min-[36rem]:grid-cols-2 @min-[60rem]:grid-cols-3'
                        : 'flex flex-col gap-2'
                "
            >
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
        </slot>
    </section>
</template>
