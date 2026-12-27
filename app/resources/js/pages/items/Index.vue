<script setup lang="ts">
import { ref, shallowRef } from 'vue';
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import ItemCard from '@/components/items/ItemCard.vue';
import ItemModal from '@/components/items/ItemModal.vue';
import { useItemDirectory } from '@/components/items/useItemDirectory';
import type { ItemDirectoryProps, ItemRow } from '@/types/items';

const props = defineProps<ItemDirectoryProps>();
const { config, filters, search, sort, filter, reset } =
    useItemDirectory(props);
const open = ref(false);
const row = shallowRef<ItemRow | null>(null);
const removing = ref(false);
function show(selected: ItemRow | null, remove = false) {
    row.value = selected;
    removing.value = remove;
    open.value = true;
}
</script>
<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :page="records"
        @create="show(null)"
        @search="search"
        @sort="sort"
        @filter="filter"
        @reset-filters="reset"
    >
        <template #card="{ row: item }"
            ><ItemCard
                :row="item"
                :editable="canEdit"
                :deletable="canDelete"
                @edit="show(item)"
                @remove="show(item, true)"
        /></template>
        <template #dialogs
            ><ItemModal
                v-model:open="open"
                :context="props"
                :row="row"
                :removing="removing"
        /></template>
    </EntityDirectoryPage>
</template>
