<script setup lang="ts">
import { computed } from 'vue';
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import LocationCard from '@/components/locations/LocationCard.vue';
import LocationModal from '@/components/locations/LocationModal.vue';
import { useLocationDirectory } from '@/components/locations/useLocationDirectory';
import { locationDirectoryConfig } from '@/components/locations/locationDirectoryConfig';
import { index } from '@/routes/locations';
import type { LocationDirectoryProps } from '@/types/locations';

const props = defineProps<LocationDirectoryProps>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'locations', href: index() }] },
});
const {
    filters,
    selected,
    removing,
    open,
    search,
    reset,
    applyFilter,
    sortBy,
    showModal,
} = useLocationDirectory(props);
const config = computed(() => locationDirectoryConfig(props, filters));
</script>

<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :page="locations"
        @create="showModal(null)"
        @search="search"
        @sort="sortBy"
        @filter="applyFilter"
        @reset-filters="reset"
    >
        <template #card="{ row }">
            <LocationCard
                :location="row"
                :can-edit="canEdit"
                :can-delete="canDelete"
                @edit="showModal(row)"
                @remove="showModal(row, true)"
            />
        </template>
        <template #dialogs>
            <LocationModal
                v-model:open="open"
                :context="props"
                :row="selected"
                :removing="removing"
            />
        </template>
    </EntityDirectoryPage>
</template>
