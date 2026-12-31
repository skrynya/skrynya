<script setup lang="ts">
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import CollectionCard from '@/components/collections/CollectionCard.vue';
import CollectionModal from '@/components/collections/CollectionModal.vue';
import { useCollectionDirectory } from '@/components/collections/useCollectionDirectory';
import { useDirectoryEditor } from '@/components/directory/useDirectoryEditor';
import { index } from '@/routes/item-collections';
import type { CollectionRow, CollectionsIndex } from '@/types/collections';

const props = defineProps<CollectionsIndex>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'collections', href: index() }] },
});
const { config, filters, search, sort, filter, reset } =
    useCollectionDirectory(props);
const { editor, showEditor } = useDirectoryEditor<CollectionRow>(props);
</script>
<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :page="records"
        @create="showEditor(null)"
        @search="search"
        @sort="sort"
        @filter="filter"
        @reset-filters="reset"
    >
        <template #card="{ row }"
            ><CollectionCard
                :row="row"
                :editable="canEdit"
                :deletable="canDelete"
                @edit="showEditor(row)"
                @remove="showEditor(row, true)"
        /></template>
        <template #dialogs>
            <CollectionModal
                v-model:open="editor.open"
                :context="props"
                :row="editor.row"
                :removing="editor.removing"
            />
        </template>
    </EntityDirectoryPage>
</template>
