<script setup lang="ts">
import EntitySectionLinks from './EntitySectionLinks.vue';
import type { NavigationEntry } from '@/types/ui';
defineProps<{
    entries: NavigationEntry[];
    active: string | null;
    label: string;
}>();
</script>
<template>
    <header
        class="flex min-h-11 flex-wrap items-center justify-between gap-x-3 gap-y-2 border-b border-border"
    >
        <EntitySectionLinks
            :entries="entries"
            :active="active"
            :label="label"
        />
        <slot />
    </header>
</template>
