<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import { dashboard } from '@/routes';
import type { WorkspaceData } from '@/types/workspace';
import SidebarNavigation from './SidebarNavigation.vue';
import SidebarFooter from './SidebarFooter.vue';

defineProps<{
    workspace: WorkspaceData;
    expanded: boolean;
    name: string;
    collapsible?: boolean;
    mobile?: boolean;
}>();
defineEmits<{ toggle: []; expand: []; navigate: [] }>();
</script>

<template>
    <div class="flex h-full min-h-0 flex-col gap-3">
        <header
            class="flex h-12 shrink-0 items-center"
            :class="
                mobile ? 'px-2 pr-12' : expanded ? 'px-2' : 'justify-center'
            "
        >
            <Link :href="dashboard()" @click="$emit('navigate')">
                <AppLogo :icon-only="!expanded" :compact="mobile" />
            </Link>
        </header>
        <SidebarNavigation
            :groups="workspace.groups"
            :expanded="expanded"
            :label="workspace.copy.navigation"
            :unavailable="workspace.copy.coming_soon"
            @expand="$emit('expand')"
            @navigate="$emit('navigate')"
        />
        <SidebarFooter
            :workspace="workspace"
            :expanded="expanded"
            :name="name"
            :collapsible="collapsible"
            :mobile="mobile"
            @toggle="$emit('toggle')"
            @navigate="$emit('navigate')"
        />
    </div>
</template>
