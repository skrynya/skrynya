<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import {
    DropdownMenu,
    DropdownMenuRadioItem,
} from '@/components/ui/dropdown-menu';
import { useOrganizationSwitch } from '@/composables/useOrganizationSwitch';
import type { WorkspaceData } from '@/types/workspace';
import WorkspaceSwitcherTrigger from './WorkspaceSwitcherTrigger.vue';
import WorkspaceSwitcherMenu from './WorkspaceSwitcherMenu.vue';
import OrganizationAvatar from './OrganizationAvatar.vue';
import {
    organizationSwitcherState,
    organizationSwitchTarget,
} from './organizationSwitcherState';

const props = defineProps<{ workspace: WorkspaceData; expanded: boolean }>();
const emit = defineEmits<{ selected: [] }>();
const page = usePage();
const { switching, switchTo } = useOrganizationSwitch(() => emit('selected'));
const verified = computed(() =>
    Boolean(page.props.auth.user?.email_verified_at),
);
const state = computed(() =>
    organizationSwitcherState(props.workspace, verified.value, switching.value),
);

function select(value: unknown) {
    const id = organizationSwitchTarget(
        props.workspace,
        value,
        verified.value,
        switching.value,
    );
    if (id !== null) switchTo(id);
}
</script>

<template>
    <DropdownMenu>
        <WorkspaceSwitcherTrigger
            :label="workspace.copy.organization"
            :title="state.current?.name ?? workspace.copy.no_organization"
            :action="workspace.copy.switch_organization"
            :expanded="expanded"
            :disabled="state.disabled"
        >
            <OrganizationAvatar :organization="state.current" />
        </WorkspaceSwitcherTrigger>
        <WorkspaceSwitcherMenu
            :active-value="String(workspace.activeOrganizationId ?? '')"
            :has-choices="workspace.organizations.length > 0"
            :directory-link="
                state.directoryLink
                    ? { ...state.directoryLink, icon: 'building-2' }
                    : null
            "
            :label="workspace.copy.switch_organization"
            :expanded="expanded"
            @select="select"
            @navigate="emit('selected')"
        >
            <DropdownMenuRadioItem
                v-for="organization in workspace.organizations"
                :key="organization.id"
                :value="String(organization.id)"
                class="cursor-pointer gap-2 py-2"
            >
                <OrganizationAvatar :organization="organization" />
                <span class="min-w-0 truncate">{{ organization.name }}</span>
            </DropdownMenuRadioItem>
        </WorkspaceSwitcherMenu>
    </DropdownMenu>
</template>
