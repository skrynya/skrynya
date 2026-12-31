<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import EntityInformationGrid from '@/components/directory/EntityInformationGrid.vue';
import VehicleGallery from '@/components/vehicles/VehicleGallery.vue';
import VehicleDialog from '@/components/vehicles/VehicleDialog.vue';
import { __ } from '@/composables/useTranslation';
import { show as showBrand } from '@/routes/brands';
import { show as showPerson } from '@/routes/persons';
import { show as showRoom } from '@/routes/rooms';
import { index, organization as list } from '@/routes/vehicles';
import type { VehicleShow } from '@/types/vehicles';
import type {
    EntityDetailsConfig,
    EntityInformationEntry,
} from '@/types/entity-pages';
const props = defineProps<VehicleShow>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'vehicles', href: index() }] },
});
const open = ref(false);
const config = computed<EntityDetailsConfig>(() => ({
    title: props.vehicle.name,
    backLabel: __('vehicle.title'),
    backHref: list(props.organization.id),
    wide: true,
    hero: {
        icon: props.vehicle.icon,
        fallback: 'car',
        image: props.vehicle.image,
        cover: props.vehicle.image_header,
    },
    actions: {
        canEdit: props.canEdit && !!props.vehicle.edit,
        canDelete: false,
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
const fields = computed<EntityInformationEntry[]>(() =>
    [
        {
            key: 'vin',
            label: __('vehicle.vin'),
            value: props.vehicle.vin_number,
            icon: 'barcode',
        },
        {
            key: 'plate',
            label: __('vehicle.plate'),
            value: props.vehicle.registration_plate,
            icon: 'rectangle-horizontal',
        },
        {
            key: 'odometer',
            label: __('vehicle.odometer'),
            value:
                props.vehicle.odometer_km == null
                    ? null
                    : String(props.vehicle.odometer_km),
            icon: 'gauge',
        },
    ].filter((field) => field.value != null && field.value !== ''),
);
</script>
<template>
    <EntityDetailsPage :config="config" @edit="open = true">
        <template #header>
            <div
                class="flex flex-wrap justify-center gap-x-4 gap-y-1 text-sm sm:justify-start"
            >
                <Link
                    v-if="vehicle.brand_id && vehicle.brandName"
                    class="text-brand hover:underline"
                    :href="
                        showBrand({
                            organization: organization.id,
                            record: vehicle.brand_id,
                        })
                    "
                    >{{ __('vehicle.brand') }}: {{ vehicle.brandName }}</Link
                >
                <Link
                    v-if="vehicle.owner_person_id && vehicle.ownerPersonName"
                    class="text-brand hover:underline"
                    :href="
                        showPerson({
                            organization: organization.id,
                            person: vehicle.owner_person_id,
                        })
                    "
                    >{{ __('vehicle.owner') }}:
                    {{ vehicle.ownerPersonName }}</Link
                >
                <Link
                    v-if="vehicle.room_id && vehicle.roomName"
                    class="text-brand hover:underline"
                    :href="
                        showRoom({
                            organization: organization.id,
                            room: vehicle.room_id,
                        })
                    "
                    >{{ __('vehicle.parking') }}: {{ vehicle.roomName }}</Link
                >
            </div>
        </template>
        <template #before>
            <section v-if="fields.length" class="space-y-3">
                <h2 class="font-semibold">{{ __('vehicle.info') }}</h2>
                <EntityInformationGrid :fields="fields" />
            </section>
            <VehicleGallery
                v-if="vehicle.gallery.length"
                :images="vehicle.gallery"
                :title="vehicle.name"
            />
        </template>
        <template #dialogs
            ><VehicleDialog
                v-model:open="open"
                :context="props"
                :row="vehicle"
                detail
        /></template>
    </EntityDetailsPage>
</template>
