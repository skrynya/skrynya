<script setup lang="ts">
import DirectoryLayout from '@/components/directory/DirectoryLayout.vue';
import DirectoryNavigationPanel from './DirectoryNavigationPanel.vue';
import type { NavigationEntry } from '@/types/ui';

export type DirectoryTab = NavigationEntry;

defineProps<{
    title: string;
    description?: string;
    navigationLabel: string;
    navigationHeading?: string;
    tabs: DirectoryTab[];
    active: string;
}>();
</script>

<template>
    <DirectoryLayout :title="title" :description="description">
        <DirectoryNavigationPanel
            :navigation-label="navigationLabel"
            :navigation-heading="navigationHeading"
            :tabs="tabs"
            :active="active"
        >
            <slot />
        </DirectoryNavigationPanel>
    </DirectoryLayout>
</template>
