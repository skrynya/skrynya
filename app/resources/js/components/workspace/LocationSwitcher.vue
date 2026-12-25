<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import {
    DropdownMenu,
    DropdownMenuRadioItem,
} from '@/components/ui/dropdown-menu';
import { select } from '@/routes/location';
import { index } from '@/routes/locations';
import type { WorkspaceData } from '@/types/workspace';
import LocationAvatar from './LocationAvatar.vue';
import WorkspaceSwitcherTrigger from './WorkspaceSwitcherTrigger.vue';
import WorkspaceSwitcherMenu from './WorkspaceSwitcherMenu.vue';
import {
    allLocationsValue,
    locationSwitchTarget,
} from './locationSwitcherState';

const props = defineProps<{ workspace: WorkspaceData; expanded: boolean }>();
const emit = defineEmits<{ selected: [] }>();
const page = usePage();
const switching = ref(false);
const verified = computed(() =>
    Boolean(page.props.auth.user?.email_verified_at),
);
const current = computed(() =>
    props.workspace.locations.find(
        ({ id }) => id === props.workspace.activeLocationId,
    ),
);

function choose(value: unknown) {
    const target = locationSwitchTarget(
        props.workspace,
        value,
        verified.value,
        switching.value,
    );
    if (!target) return;
    switching.value = true;
    router.flushAll();
    router.post(select.url(), target, {
        preserveScroll: false,
        preserveState: false,
        onSuccess: () => emit('selected'),
        onFinish: () => {
            switching.value = false;
        },
    });
}
</script>

<template>
    <DropdownMenu>
        <WorkspaceSwitcherTrigger
            :label="workspace.copy.location"
            :title="current?.name ?? workspace.copy.all_locations"
            :action="workspace.copy.switch_location"
            :expanded="expanded"
            :disabled="!verified || switching"
        >
            <LocationAvatar :location="current" />
        </WorkspaceSwitcherTrigger>
        <WorkspaceSwitcherMenu
            :active-value="
                String(workspace.activeLocationId ?? allLocationsValue)
            "
            :directory-link="{
                href: index.url(),
                label: workspace.copy.locations,
                icon: 'map-pinned',
            }"
            :label="workspace.copy.switch_location"
            :expanded="expanded"
            @select="choose"
            @navigate="emit('selected')"
        >
            <DropdownMenuRadioItem
                :value="allLocationsValue"
                class="cursor-pointer gap-2 py-2"
            >
                <LocationAvatar />
                <span>{{ workspace.copy.all_locations }}</span>
            </DropdownMenuRadioItem>
            <DropdownMenuRadioItem
                v-for="location in workspace.locations"
                :key="location.id"
                :value="String(location.id)"
                class="cursor-pointer gap-2 py-2"
            >
                <LocationAvatar :location="location" />
                <span class="min-w-0 truncate">{{ location.name }}</span>
            </DropdownMenuRadioItem>
        </WorkspaceSwitcherMenu>
    </DropdownMenu>
</template>
