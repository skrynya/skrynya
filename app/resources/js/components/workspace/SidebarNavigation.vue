<script setup lang="ts">
import type { WorkspaceNavGroup } from '@/types/workspace';
import SidebarNavItem from './SidebarNavItem.vue';

defineProps<{
    groups: WorkspaceNavGroup[];
    expanded: boolean;
    label: string;
    unavailable: string;
}>();
defineEmits<{ expand: []; navigate: [] }>();
</script>

<template>
    <nav
        :aria-label="label"
        class="min-h-0 flex-1 [scrollbar-width:thin] space-y-6 overflow-x-hidden overflow-y-auto py-3"
    >
        <section v-for="group in groups" :key="group.key">
            <h3
                class="px-3 text-xs font-semibold text-gray-400 uppercase dark:text-gray-500"
                :class="{ 'text-center': !expanded }"
            >
                <span v-if="expanded">{{ group.label }}</span>
                <span v-else aria-hidden="true">•••</span>
            </h3>
            <ul class="mt-2 space-y-0.5">
                <SidebarNavItem
                    v-for="item in group.items"
                    :key="item.key"
                    :item="item"
                    :expanded="expanded"
                    :unavailable="unavailable"
                    @expand="$emit('expand')"
                    @navigate="$emit('navigate')"
                />
            </ul>
        </section>
    </nav>
</template>
