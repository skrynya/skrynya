<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { index as changelog } from '@/routes/changelog';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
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
    mobile?: boolean;
}>();
defineEmits<{ toggle: []; navigate: [] }>();
const optionsOpen = ref(false);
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
        <Collapsible
            :open="!mobile || optionsOpen"
            class="space-y-2"
            @update:open="optionsOpen = $event"
        >
            <OrganizationSwitcher
                v-if="mobile"
                :workspace="workspace"
                :expanded="expanded"
                @selected="$emit('navigate')"
            />
            <CollapsibleTrigger v-if="mobile" as-child>
                <Button
                    type="button"
                    variant="ghost"
                    size="auto"
                    class="w-full justify-start gap-3 rounded-lg px-3 py-2 text-sm text-muted-foreground"
                >
                    <DynamicIcon
                        name="sliders-horizontal"
                        class="size-4 shrink-0"
                    />
                    <span class="min-w-0 flex-1 truncate text-left">{{
                        workspace.copy.more_settings
                    }}</span>
                    <DynamicIcon
                        name="chevron-down"
                        class="size-4 shrink-0 transition-transform"
                        :class="{ 'rotate-180': optionsOpen }"
                    />
                </Button>
            </CollapsibleTrigger>
            <CollapsibleContent
                class="space-y-2"
                :class="mobile ? 'max-h-[35dvh] overflow-y-auto' : ''"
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
                    v-if="!mobile"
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
            </CollapsibleContent>
        </Collapsible>
        <div
            class="flex items-center gap-1.5"
            :class="expanded ? 'justify-between' : 'flex-col'"
        >
            <Link
                :href="changelog.url()"
                class="flex min-w-0 items-center gap-1.5 rounded px-1 font-mono text-[11px] text-gray-500 hover:text-brand focus-visible:ring-2 focus-visible:ring-brand-tint dark:text-gray-400"
                :aria-label="workspace.copy.changelog ?? 'Changelog'"
                :title="
                    (workspace.copy.changelog ?? 'Changelog') +
                    ': ' +
                    name +
                    ' ' +
                    (workspace.version ?? workspace.copy.development)
                "
                @click="$emit('navigate')"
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
            </Link>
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
