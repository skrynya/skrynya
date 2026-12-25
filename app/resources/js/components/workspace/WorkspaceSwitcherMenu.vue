<script setup lang="ts">
import {
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuRadioGroup,
} from '@/components/ui/dropdown-menu';
import WorkspaceMenuLink from './WorkspaceMenuLink.vue';

withDefaults(
    defineProps<{
        activeValue: string;
        directoryLink: { href: string; label: string; icon: string } | null;
        label: string;
        expanded: boolean;
        hasChoices?: boolean;
    }>(),
    { hasChoices: true },
);
defineEmits<{ select: [value: unknown]; navigate: [] }>();
</script>

<template>
    <DropdownMenuContent
        :side="expanded ? 'top' : 'right'"
        align="start"
        class="max-h-[var(--reka-dropdown-menu-content-available-height)] max-w-[min(20rem,90vw)] min-w-56 overflow-y-auto rounded-lg border-gray-200 bg-white shadow-lg dark:border-gray-700/60 dark:bg-gray-800"
    >
        <DropdownMenuLabel
            class="text-xs font-semibold text-gray-400 uppercase"
        >
            {{ label }}
        </DropdownMenuLabel>
        <DropdownMenuRadioGroup
            :model-value="activeValue"
            @update:model-value="$emit('select', $event)"
        >
            <slot />
        </DropdownMenuRadioGroup>
        <template v-if="directoryLink">
            <DropdownMenuSeparator v-if="hasChoices" />
            <WorkspaceMenuLink
                :href="directoryLink.href"
                :label="directoryLink.label"
                :icon="directoryLink.icon"
                @navigate="$emit('navigate')"
            />
        </template>
    </DropdownMenuContent>
</template>
