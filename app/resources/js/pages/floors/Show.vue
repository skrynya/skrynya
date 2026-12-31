<script setup lang="ts">
import { computed, ref } from 'vue';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import type { EntityDetailsConfig } from '@/types/entity-pages';
import FloorModal from '@/components/floors/FloorModal.vue';
import RoomModal from '@/components/rooms/RoomModal.vue';
import type { RoomContext } from '@/types/rooms';
import { __ } from '@/composables/useTranslation';
import {
    index,
    organization as floorIndex,
    show as showFloor,
} from '@/routes/floors';
import {
    organization as locationIndex,
    show as showLocation,
} from '@/routes/locations';
import type { FloorContext, FloorRow } from '@/types/floors';
import type { EntitySections } from '@/types/entity-sections';
const props = defineProps<
    FloorContext &
        EntitySections & { floor: FloorRow; roomContext?: RoomContext | null }
>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'floors', href: index() }] },
});
const open = ref(false);
const roomOpen = ref(false);
function sectionAction(key: string) {
    if (key === 'add-room' && props.roomContext) roomOpen.value = true;
}
const removing = ref(false);
function showModal(remove = false) {
    removing.value = remove;
    open.value = true;
}
const config = computed<EntityDetailsConfig>(() => ({
    title: props.floor.name,
    backLabel: __('floor.title'),
    backHref: floorIndex(props.organization.id),
    wide: true,
    hero: {
        cover: props.floor.imageHeader,
        image: props.floor.image,
        fallback: 'layers',
        breadcrumbs: [
            {
                title: __('location.title'),
                href: locationIndex(props.organization.id),
            },
            {
                title: props.floor.locationName,
                href: showLocation({
                    organization: props.organization.id,
                    location: props.floor.locationId,
                }),
            },
            {
                title: props.floor.name,
                href: showFloor({
                    organization: props.organization.id,
                    floor: props.floor.id,
                }),
            },
        ],
    },
    actions: {
        canEdit: props.canEdit && !!props.floor.edit,
        canDelete: props.canDelete && !!props.deleteDialog,
    },
    sections: {
        kind: 'related',
        data: {
            sectionNavigation: props.sectionNavigation,
            activeSection: props.activeSection,
            sections: props.sections,
        },
    },
}));
</script>
<template>
    <EntityDetailsPage
        :config="config"
        :print-target="{
            organizationId: props.organization.id,
            record: { type: 'floor', id: props.floor.id },
        }"
        @edit="showModal()"
        @remove="showModal(true)"
        @section-action="sectionAction"
    >
        <template #dialogs>
            <RoomModal
                v-if="roomContext"
                v-model:open="roomOpen"
                :context="roomContext"
                :row="null"
                :removing="false"
                :floor-id="floor.id"
            />
            <FloorModal
                v-model:open="open"
                :context="props"
                :row="floor"
                :removing="removing"
                detail
            />
        </template>
    </EntityDetailsPage>
</template>
