<script setup lang="ts">
import { computed } from 'vue';
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import RoomCard from '@/components/rooms/RoomCard.vue';
import RoomModal from '@/components/rooms/RoomModal.vue';
import { useRoomDirectory } from '@/components/rooms/useRoomDirectory';
import { roomDirectoryConfig } from '@/components/rooms/roomDirectoryConfig';
import { index } from '@/routes/rooms';
import type { RoomDirectoryProps } from '@/types/rooms';

const props = defineProps<RoomDirectoryProps>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'rooms', href: index() }] },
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
} = useRoomDirectory(props);
const config = computed(() => roomDirectoryConfig(props, filters));
</script>
<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :page="rooms"
        @create="showModal(null)"
        @search="search"
        @sort="sortBy"
        @filter="applyFilter"
        @reset-filters="reset"
    >
        <template #card="{ row }">
            <RoomCard
                :room="row"
                :can-edit="canEdit"
                :can-delete="canDelete"
                @edit="showModal(row)"
                @remove="showModal(row, true)"
            />
        </template>
        <template #dialogs>
            <RoomModal
                v-model:open="open"
                :context="props"
                :row="selected"
                :removing="removing"
                :floor-id="filters.floor_id"
                :location-id="filters.location_id"
            />
        </template>
    </EntityDirectoryPage>
</template>
