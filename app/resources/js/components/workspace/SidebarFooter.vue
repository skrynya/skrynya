<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import type { WorkspaceData } from '@/types/workspace';
import LanguageSwitcher from './LanguageSwitcher.vue';
import LocationSwitcher from './LocationSwitcher.vue';
import OrganizationSwitcher from './OrganizationSwitcher.vue';
import SidebarNavItem from './SidebarNavItem.vue';

const props = defineProps<{
    workspace: WorkspaceData;
    expanded: boolean;
    name: string;
    collapsible?: boolean;
}>();
defineEmits<{ toggle: []; navigate: [] }>();
const toggleLabel = computed(() =>
    props.expanded
        ? props.workspace.copy.collapse_sidebar
        : props.workspace.copy.expand_sidebar,
);
const version = computed(() =>
    props.workspace.version
        ? 'v' + props.workspace.version
        : props.workspace.copy.development,
);
</script>

<template>
    <footer
        class="shrink-0 space-y-2 border-t border-gray-100 pt-3 dark:border-gray-700/60"
    >
        <LanguageSwitcher
            :label="workspace.copy.language"
            :expanded="expanded"
            @selected="$emit('navigate')"
        />
        <LocationSwitcher
            v-if="workspace.canViewLocations"
            :workspace="workspace"
            :expanded="expanded"
            @selected="$emit('navigate')"
        />
        <OrganizationSwitcher
            :workspace="workspace"
            :expanded="expanded"
            @selected="$emit('navigate')"
        />
        <ul v-if="workspace.footerItems?.length" class="space-y-0.5">
            <SidebarNavItem
                v-for="item in workspace.footerItems"
                :key="item.key"
                :item="item"
                :expanded="expanded"
                :unavailable="workspace.copy.coming_soon"
                @navigate="$emit('navigate')"
            />
        </ul>
        <div
            class="flex items-center gap-1.5"
            :class="expanded ? 'justify-between' : 'flex-col'"
        >
            <div
                class="flex min-w-0 items-center gap-1.5 px-1 font-mono text-[11px] text-gray-500 dark:text-gray-400"
                :title="
                    name +
                    ' ' +
                    (workspace.version ?? workspace.copy.development)
                "
            >
                <span
                    v-if="expanded"
                    class="size-1.5 shrink-0 rounded-full bg-success"
                    aria-hidden="true"
                />
                <span v-if="expanded" class="truncate font-semibold uppercase"
                    >SKRYNY4</span
                >
                <span class="shrink-0">{{ version }}</span>
            </div>
            <Button
                v-if="collapsible"
                type="button"
                variant="ghost"
                size="auto"
                :aria-label="toggleLabel"
                :title="toggleLabel"
                :aria-expanded="expanded"
                class="rounded-md p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 focus-visible:ring-2 focus-visible:ring-brand-tint dark:hover:bg-gray-700/50"
                @click="$emit('toggle')"
            >
                <DynamicIcon
                    :name="expanded ? 'panel-left-close' : 'panel-left-open'"
                    class="size-4"
                />
            </Button>
        </div>
    </footer>
</template>
