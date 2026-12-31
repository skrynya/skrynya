<script setup lang="ts">
import { computed, ref } from 'vue';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import type { EntityDetailsConfig } from '@/types/entity-pages';
import DynamicIcon from '@/components/DynamicIcon.vue';
import LocationBadges from '@/components/locations/LocationBadges.vue';
import LocationFloorModal from '@/components/locations/LocationFloorModal.vue';
import LocationModal from '@/components/locations/LocationModal.vue';
import { __ } from '@/composables/useTranslation';
import {
    index,
    organization as organizationIndex,
    show as showLocation,
} from '@/routes/locations';
import type { LocationContext, LocationRow } from '@/types/locations';
import type { EntitySections } from '@/types/entity-sections';

const props = defineProps<
    LocationContext & EntitySections & { location: LocationRow }
>();
const open = ref(false);
const floorOpen = ref(false);
const removing = ref(false);
function showModal(remove = false) {
    removing.value = remove;
    open.value = true;
}
defineOptions({
    layout: { breadcrumbs: [{ title: 'locations', href: index() }] },
});
const config = computed<EntityDetailsConfig>(() => ({
    title: props.location.name,
    backLabel: __('location.title'),
    backHref: organizationIndex(props.organization.id),
    wide: true,
    hero: {
        active: props.location.isActive,
        cover: props.location.imageHeader,
        image: props.location.image,
        icon: props.location.icon,
        fallback: 'map-pin',
        breadcrumbs: [
            {
                title: __('location.title'),
                href: organizationIndex(props.organization.id),
            },
            {
                title: props.location.name,
                href: showLocation({
                    organization: props.organization.id,
                    location: props.location.id,
                }),
            },
        ],
    },
    actions: {
        canEdit: props.canEdit && !!props.location.edit,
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
function sectionAction(key: string) {
    if (key === 'add-floor' && props.canCreateFloor && props.floorSchema)
        floorOpen.value = true;
}
</script>
<template>
    <EntityDetailsPage
        :config="config"
        :print-target="{
            organizationId: props.organization.id,
            record: { type: 'location', id: props.location.id },
        }"
        @edit="showModal()"
        @remove="showModal(true)"
        @section-action="sectionAction"
    >
        <template #header>
            <p class="text-sm text-muted-foreground">{{ organization.name }}</p>
            <div class="flex flex-wrap justify-center sm:justify-start">
                <LocationBadges :location="location" :show-counts="false" />
            </div>
            <div
                class="flex flex-wrap justify-center gap-x-4 gap-y-1 text-xs text-muted-foreground sm:justify-start"
            >
                <span
                    v-if="location.address"
                    class="inline-flex items-center gap-1.5"
                >
                    <DynamicIcon name="map-pin" class="size-3.5" />{{
                        location.address
                    }}
                </span>
                <span
                    v-if="location.createdAt"
                    class="inline-flex items-center gap-1.5"
                >
                    <DynamicIcon name="calendar" class="size-3.5" />
                    {{ __('location.created_at') }}:
                    {{ new Date(location.createdAt).toLocaleDateString() }}
                </span>
            </div>
        </template>
        <template #before>
            <section v-if="location.description" class="space-y-2">
                <h2 class="text-xl font-bold">
                    {{ __('location.fields.description') }}
                </h2>
                <p class="text-sm whitespace-pre-wrap text-muted-foreground">
                    {{ location.description }}
                </p>
            </section>
        </template>
        <template #dialogs>
            <LocationFloorModal
                v-if="canCreateFloor && floorSchema"
                v-model:open="floorOpen"
                :location="location"
                :schema="floorSchema"
                :translation-fields="floorTranslationFields"
            />
            <LocationModal
                v-model:open="open"
                :context="props"
                :row="location"
                :removing="removing"
                detail
            />
        </template>
    </EntityDetailsPage>
</template>
