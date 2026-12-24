<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { DropdownMenu } from '@/components/ui/dropdown-menu';
import { useOrganizationSwitch } from '@/composables/useOrganizationSwitch';
import type { WorkspaceData } from '@/types/workspace';
import OrganizationSwitcherTrigger from './OrganizationSwitcherTrigger.vue';
import OrganizationSwitcherMenu from './OrganizationSwitcherMenu.vue';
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
        <OrganizationSwitcherTrigger
            :current="state.current"
            :copy="workspace.copy"
            :expanded="expanded"
            :disabled="state.disabled"
        />
        <OrganizationSwitcherMenu
            :organizations="workspace.organizations"
            :active-id="workspace.activeOrganizationId"
            :directory-link="state.directoryLink"
            :copy="workspace.copy"
            :expanded="expanded"
            @select="select"
            @navigate="emit('selected')"
        />
    </DropdownMenu>
</template>
