<script setup lang="ts">
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import CatalogCard from '@/components/catalog/CatalogCard.vue';
import CatalogModal from '@/components/catalog/CatalogModal.vue';
import { useCatalogDirectory } from '@/components/catalog/useCatalogDirectory';
import { useCatalogDialog } from '@/components/catalog/useCatalogDialog';
import type { CatalogDirectoryProps } from '@/types/catalog';

const props = defineProps<CatalogDirectoryProps>();
const { config, filters, search, sort, filter, reset } =
    useCatalogDirectory(props);
const { open, row, removing, show } = useCatalogDialog(props);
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
        <template #card="{ row: record }">
            <CatalogCard
                :row="record"
                :fallback="icon"
                :editable="canEdit"
                :deletable="canDelete"
                @edit="show(record)"
                @remove="show(record, true)"
            />
        </template>
        <template #dialogs>
            <CatalogModal
                v-model:open="open"
                :context="props"
                :row="row"
                :removing="removing"
            />
        </template>
    </EntityDirectoryPage>
</template>
