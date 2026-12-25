<script setup lang="ts">
import { computed, ref } from 'vue';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import type { EntityDetailsConfig } from '@/types/entity-pages';
import FloorModal from '@/components/floors/FloorModal.vue';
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
    FloorContext & EntitySections & { floor: FloorRow }
>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'floors', href: index() }] },
});
const open = ref(false);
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
        @edit="showModal()"
        @remove="showModal(true)"
    >
        <template #dialogs>
            <FloorModal
                v-model:open="open"
                :context="props"
                :row="floor"
                :removing="removing"
            />
        </template>
    </EntityDetailsPage>
</template>
