<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import DirectoryPageButton from './DirectoryPageButton.vue';
import type { DirectoryPage } from '@/types/ui';

const props = defineProps<{
    page: DirectoryPage;
    previous?: string;
    next?: string;
    pageLabel?: string;
    compact?: boolean;
    preserveScroll?: boolean;
    preserveState?: boolean;
}>();

const previousLabel = computed(() => props.previous ?? __('access.previous'));
const nextLabel = computed(() => props.next ?? __('access.next'));
const indicator = computed(() => {
    const position = `${props.page.current_page} / ${props.page.last_page}`;
    return props.pageLabel ? `${props.pageLabel} ${position}` : position;
});
</script>

<template>
    <nav
        v-if="page.last_page > 1"
        class="flex items-center justify-between"
        :class="compact ? 'mt-4 gap-2' : 'mt-5 gap-3'"
    >
        <DirectoryPageButton
            :href="page.prev_page_url"
            :label="previousLabel"
            :compact="compact"
            :preserve-scroll="preserveScroll"
            :preserve-state="preserveState"
        />
        <span
            :class="
                compact
                    ? 'text-xs text-gray-500'
                    : 'text-sm text-muted-foreground'
            "
        >
            {{ indicator }}
        </span>
        <DirectoryPageButton
            :href="page.next_page_url"
            :label="nextLabel"
            :compact="compact"
            :preserve-scroll="preserveScroll"
            :preserve-state="preserveState"
        />
    </nav>
</template>
