<script setup lang="ts">
import { computed } from 'vue';
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import FloorCard from '@/components/floors/FloorCard.vue';
import FloorModal from '@/components/floors/FloorModal.vue';
import { useFloorDirectory } from '@/components/floors/useFloorDirectory';
import { floorDirectoryConfig } from '@/components/floors/floorDirectoryConfig';
import { index } from '@/routes/floors';
import type { FloorDirectoryProps } from '@/types/floors';

const props = defineProps<FloorDirectoryProps>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'floors', href: index() }] },
});
const {
    filters,
    selected,
    removing,
    open,
    search,
    applyFilter,
    sortBy,
    reset,
    showModal,
} = useFloorDirectory(props);
const config = computed(() => floorDirectoryConfig(props, filters));
</script>
<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :page="floors"
        @create="showModal(null)"
        @search="search"
        @sort="sortBy"
        @filter="applyFilter"
        @reset-filters="reset"
    >
        <template #card="{ row }">
            <FloorCard
                :floor="row"
                :can-edit="canEdit"
                :can-delete="canDelete"
                @edit="showModal(row)"
                @remove="showModal(row, true)"
            />
        </template>
        <template #dialogs>
            <FloorModal
                v-model:open="open"
                :context="props"
                :row="selected"
                :removing="removing"
                :location-id="filters.location_id"
            />
        </template>
    </EntityDirectoryPage>
</template>
