<script setup lang="ts">
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import VehicleCard from '@/components/vehicles/VehicleCard.vue';
import VehicleDialog from '@/components/vehicles/VehicleDialog.vue';
import { useVehicleDirectory } from '@/components/vehicles/useVehicleDirectory';
import { useDirectoryEditor } from '@/components/directory/useDirectoryEditor';
import { index } from '@/routes/vehicles';
import type { VehicleRow, VehiclesIndex } from '@/types/vehicles';

const props = defineProps<VehiclesIndex>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'vehicles', href: index() }] },
});
const { config, filters, search, filter, reset, sort } =
    useVehicleDirectory(props);
const { editor, showEditor } = useDirectoryEditor<VehicleRow>(props);
</script>
<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :page="vehicles"
        @create="showEditor(null)"
        @search="search"
        @filter="filter"
        @reset-filters="reset"
        @sort="sort"
    >
        <template #card="{ row }"
            ><VehicleCard
                :organization="organization.id"
                :row="row"
                :can-edit="canEdit"
                @edit="showEditor(row)"
        /></template>
        <template #dialogs
            ><VehicleDialog
                v-model:open="editor.open"
                :context="props"
                :row="editor.row"
        /></template>
    </EntityDirectoryPage>
</template>
