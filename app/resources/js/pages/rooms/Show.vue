<script setup lang="ts">
import { ROOM_ICON } from '@/components/rooms/roomIcon';
import { computed, ref } from 'vue';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import RoomVisualization from '@/components/rooms/RoomVisualization.vue';
import type { SpatialSurface } from '@/types/spatial';
import RoomModal from '@/components/rooms/RoomModal.vue';
import RoomBadges from '@/components/rooms/RoomBadges.vue';
import DimensionSummary from '@/components/DimensionSummary.vue';
import { __ } from '@/composables/useTranslation';
import {
    index,
    organization as roomIndex,
    show as showRoom,
} from '@/routes/rooms';
import { show as showFloor } from '@/routes/floors';
import {
    organization as locationIndex,
    show as showLocation,
} from '@/routes/locations';
import type { RoomContext, RoomRow } from '@/types/rooms';
import type { EntityDetailsConfig } from '@/types/entity-pages';
import type { EntitySections } from '@/types/entity-sections';

const props = defineProps<
    RoomContext &
        EntitySections & {
            room: RoomRow;
            visualization:
                | (SpatialSurface & { epoch: string; shapeRevision: string })
                | null;
        }
>();
defineOptions({ layout: { breadcrumbs: [{ title: 'rooms', href: index() }] } });
const open = ref(false);
const removing = ref(false);
function showModal(remove = false) {
    removing.value = remove;
    open.value = true;
}
const config = computed<EntityDetailsConfig>(() => ({
    title: props.room.name,
    backLabel: __('room.title'),
    backHref: roomIndex(props.organization.id),
    wide: true,
    hero: {
        active: props.room.isActive,
        cover: props.room.imageHeader,
        image: props.room.image,
        icon: props.room.icon,
        fallback: ROOM_ICON,
        breadcrumbs: [
            {
                title: __('location.title'),
                href: locationIndex(props.organization.id),
            },
            {
                title: props.room.locationName,
                href: showLocation({
                    organization: props.organization.id,
                    location: props.room.locationId,
                }),
            },
            {
                title: props.room.floorName,
                href: showFloor({
                    organization: props.organization.id,
                    floor: props.room.floorId,
                }),
            },
            {
                title: props.room.name,
                href: showRoom({
                    organization: props.organization.id,
                    room: props.room.id,
                }),
            },
        ],
    },
    actions: {
        canEdit: props.canEdit && !!props.room.edit,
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
            record: { type: 'room', id: props.room.id },
        }"
        @edit="showModal()"
        @remove="showModal(true)"
    >
        <template #header>
            <div class="flex flex-wrap justify-center sm:justify-start">
                <RoomBadges :room="room" :show-counts="false" />
            </div>
            <DimensionSummary
                :value="room.dimension"
                class="justify-center sm:justify-start"
            />
        </template>
        <template #before>
            <section v-if="room.description" class="space-y-2">
                <h2 class="text-lg font-semibold">
                    {{ __('location.fields.description') }}
                </h2>
                <p class="text-sm whitespace-pre-wrap text-muted-foreground">
                    {{ room.description }}
                </p>
            </section>
        </template>
        <template #custom-related="{ section }">
            <RoomVisualization
                v-if="section.key === 'layout' && visualization"
                :key="visualization.key"
                :surface="visualization"
                :organization-id="organization.id"
                :room-id="room.id"
                :can-edit="canEdit"
            />
        </template>
        <template #dialogs>
            <RoomModal
                v-model:open="open"
                :context="props"
                :row="room"
                :removing="removing"
                detail
            />
        </template>
    </EntityDetailsPage>
</template>
