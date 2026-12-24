<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { WorkspaceNavItem } from '@/types/workspace';

const props = defineProps<{
    item: WorkspaceNavItem;
    expanded: boolean;
    unavailable: string;
    nested?: boolean;
}>();
const emit = defineEmits<{ expand: []; navigate: [] }>();
const page = usePage();
function matches(item: WorkspaceNavItem): boolean {
    const path = page.url.split('?')[0];
    return (
        Boolean(
            item.href &&
            (path === item.href || path.startsWith(item.href + '/')),
        ) || item.children.some(matches)
    );
}
const active = computed(() => matches(props.item));
const open = ref(active.value);
watch(active, (value) => {
    if (value) open.value = true;
});

function toggle() {
    if (!props.expanded) {
        emit('expand');
        open.value = true;
    } else {
        open.value = !open.value;
    }
}
</script>

<template>
    <li>
        <button
            v-if="item.children.length"
            type="button"
            :aria-expanded="expanded && open"
            :title="item.label"
            :aria-label="item.label"
            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-800 transition-colors hover:bg-gray-100 dark:text-gray-100 dark:hover:bg-gray-700/40"
            :class="{ 'justify-center': !expanded }"
            @click="toggle"
        >
            <DynamicIcon
                :name="item.icon"
                class="size-4 shrink-0"
                :class="
                    active ? 'text-brand' : 'text-gray-400 dark:text-gray-500'
                "
            />
            <template v-if="expanded"
                ><span class="flex-1 truncate text-left">{{ item.label }}</span
                ><DynamicIcon
                    name="chevron-down"
                    class="size-3 text-gray-400 transition-transform"
                    :class="{ 'rotate-180': open }"
            /></template>
        </button>
        <component
            v-else
            :is="item.href ? Link : 'span'"
            v-bind="item.href ? { href: item.href } : { 'aria-disabled': true }"
            :aria-current="active ? 'page' : undefined"
            :aria-label="
                item.href ? item.label : item.label + ' (' + unavailable + ')'
            "
            :title="item.href ? item.label : item.label + ' · ' + unavailable"
            class="flex min-w-0 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
            :class="[
                expanded ? '' : 'justify-center',
                nested ? 'py-1.5' : '',
                active
                    ? 'bg-linear-to-r from-brand-tint/15 to-brand-tint/5 text-brand dark:from-brand-tint/25'
                    : item.href
                      ? 'text-gray-800 hover:bg-gray-100 dark:text-gray-100 dark:hover:bg-gray-700/40'
                      : 'cursor-default text-gray-500 dark:text-gray-400',
            ]"
            @click="item.href && emit('navigate')"
        >
            <DynamicIcon
                :name="item.icon"
                fallback="folder"
                class="size-4 shrink-0"
                :class="
                    active ? 'text-brand' : 'text-gray-400 dark:text-gray-500'
                "
            />
            <span v-if="expanded" class="truncate">{{ item.label }}</span>
        </component>
        <ul
            v-if="item.children.length && expanded && open"
            class="mt-1 ml-4 space-y-0.5 border-l border-gray-200 pl-2 dark:border-gray-700/60"
        >
            <SidebarNavItem
                v-for="child in item.children"
                :key="child.key"
                :item="child"
                :expanded="expanded"
                :unavailable="unavailable"
                nested
                @expand="emit('expand')"
                @navigate="emit('navigate')"
            />
        </ul>
    </li>
</template>
