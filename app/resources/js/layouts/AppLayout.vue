<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useMediaQuery } from '@vueuse/core';
import { dashboard } from '@/routes';
import { useWorkspaceTheme } from '@/composables/useWorkspaceTheme';
import AppHeader from '@/components/AppHeader.vue';
import SidebarContent from '@/components/workspace/SidebarContent.vue';
import {
    Sheet,
    SheetContent,
    SheetTitle,
    SheetDescription,
} from '@/components/ui/sheet';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

const props = withDefaults(defineProps<{ breadcrumbs?: BreadcrumbItem[] }>(), {
    breadcrumbs: () => [],
});
const page = usePage();
const workspace = computed(() => page.props.workspace);
useWorkspaceTheme(computed(() => workspace.value?.theme?.effective));
const mobileOpen = ref(false);
const expanded = ref(true);
const wide = useMediaQuery('(min-width: 1536px)');
const desktop = useMediaQuery('(min-width: 1024px)');
const desktopExpanded = computed(() => wide.value || expanded.value);
const breadcrumbs = computed(() => {
    if (!workspace.value) return props.breadcrumbs;
    if (page.component === 'Dashboard')
        return [
            { title: workspace.value.copy.dashboard_title, href: dashboard() },
        ];
    const items = [
        ...workspace.value.groups.flatMap((group) => group.items),
        ...(workspace.value.footerItems ?? []),
    ];
    return props.breadcrumbs.map((item) => {
        if (page.component.startsWith('settings/')) {
            const copy = workspace.value!.copy;
            const titles: Record<string, string> = {
                'settings/Profile': copy.profile,
                'settings/Security': copy.security,
                'settings/Appearance': copy.appearance,
                'settings/MobileTokens': copy.mobile_tokens,
            };
            return { ...item, title: titles[page.component] ?? item.title };
        }
        if (item.title === 'organizations')
            return { ...item, title: workspace.value!.copy.organizations };
        const nav = items.find((entry) => entry.key === item.title);
        return nav ? { ...item, title: nav.label } : item;
    });
});
onMounted(() => {
    expanded.value = localStorage.getItem('sidebar-expanded') !== 'false';
});
watch(expanded, (value) =>
    localStorage.setItem('sidebar-expanded', String(value)),
);
watch(desktop, (value) => {
    if (value) mobileOpen.value = false;
});
</script>

<template>
    <div
        v-if="workspace"
        class="theme-workspace flex h-dvh overflow-hidden bg-background font-sans text-foreground"
    >
        <a
            href="#main-content"
            class="sr-only z-50 rounded bg-card p-3 text-card-foreground focus:not-sr-only focus:absolute focus:top-2 focus:left-2"
            >{{ workspace.copy.skip }}</a
        >
        <Sheet v-model:open="mobileOpen">
            <aside
                class="hidden h-dvh shrink-0 border-r border-gray-200 bg-card p-4 transition-[width] duration-200 lg:block dark:border-gray-700/60"
                :class="desktopExpanded ? 'w-64' : 'w-20'"
            >
                <SidebarContent
                    :workspace="workspace"
                    :name="page.props.name"
                    :expanded="desktopExpanded"
                    :collapsible="!wide"
                    @toggle="expanded = !expanded"
                    @expand="expanded = true"
                />
            </aside>
            <SheetContent
                side="left"
                close-icon="arrow-left"
                :close-label="workspace.copy.close_sidebar"
                close-class="top-5 right-4 flex size-10 items-center justify-center rounded-md"
                class="theme-workspace w-64 max-w-[85vw] gap-0 bg-card px-4 pt-4 pb-4 lg:hidden"
            >
                <SheetTitle class="sr-only">{{
                    workspace.copy.navigation
                }}</SheetTitle>
                <SheetDescription class="sr-only">{{
                    workspace.copy.close_sidebar
                }}</SheetDescription>
                <SidebarContent
                    :workspace="workspace"
                    :name="page.props.name"
                    expanded
                    mobile
                    @navigate="mobileOpen = false"
                />
            </SheetContent>
            <div
                class="relative flex min-w-0 flex-1 [scrollbar-gutter:stable] flex-col overflow-x-hidden overflow-y-auto"
            >
                <AppHeader :breadcrumbs="breadcrumbs" :copy="workspace.copy" />
                <main id="main-content" class="w-full min-w-0 grow">
                    <slot />
                </main>
            </div>
        </Sheet>
        <Toaster />
    </div>
    <slot v-else />
</template>
