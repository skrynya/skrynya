<script setup lang="ts">
import {
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
} from '@/components/ui/dropdown-menu';
import type { WorkspaceCopy, WorkspaceOrganization } from '@/types/workspace';
import type { OrganizationDirectoryLink } from './organizationSwitcherState';
import OrganizationAvatar from './OrganizationAvatar.vue';
import WorkspaceMenuLink from './WorkspaceMenuLink.vue';

defineProps<{
    organizations: WorkspaceOrganization[];
    activeId: number | null;
    directoryLink: OrganizationDirectoryLink | null;
    copy: WorkspaceCopy;
    expanded: boolean;
}>();
defineEmits<{ select: [value: unknown]; navigate: [] }>();
</script>

<template>
    <DropdownMenuContent
        :side="expanded ? 'top' : 'right'"
        align="start"
        class="max-w-[min(20rem,90vw)] min-w-56 rounded-lg border-gray-200 bg-white shadow-lg dark:border-gray-700/60 dark:bg-gray-800"
    >
        <DropdownMenuLabel
            class="text-xs font-semibold text-gray-400 uppercase"
        >
            {{ copy.switch_organization }}
        </DropdownMenuLabel>
        <DropdownMenuRadioGroup
            :model-value="String(activeId ?? '')"
            @update:model-value="$emit('select', $event)"
        >
            <DropdownMenuRadioItem
                v-for="organization in organizations"
                :key="organization.id"
                :value="String(organization.id)"
                class="cursor-pointer gap-2 py-2"
            >
                <OrganizationAvatar :organization="organization" />
                <span class="min-w-0 truncate">{{ organization.name }}</span>
            </DropdownMenuRadioItem>
        </DropdownMenuRadioGroup>
        <template v-if="directoryLink">
            <DropdownMenuSeparator v-if="organizations.length" />
            <WorkspaceMenuLink
                :href="directoryLink.href"
                :label="directoryLink.label"
                icon="building-2"
                @navigate="$emit('navigate')"
            />
        </template>
    </DropdownMenuContent>
</template>
