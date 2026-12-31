<script setup lang="ts">
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import PersonCard from '@/components/persons/PersonCard.vue';
import PersonModal from '@/components/persons/PersonModal.vue';
import { usePersonDirectory } from '@/components/persons/usePersonDirectory';
import { useDirectoryEditor } from '@/components/directory/useDirectoryEditor';
import { index } from '@/routes/persons';
import type { PersonRow, PersonsIndex } from '@/types/persons';

const props = defineProps<PersonsIndex>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'persons', href: index() }] },
});
const { config, filters, search, sort, filter, reset } =
    usePersonDirectory(props);
const { editor, showEditor } = useDirectoryEditor<PersonRow>(props);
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
        <template #card="{ row: record }"
            ><PersonCard
                :row="record"
                :editable="canEdit"
                @edit="showEditor(record)"
        /></template>
        <template #dialogs
            ><PersonModal
                v-model:open="editor.open"
                :context="props"
                :row="editor.row"
        /></template>
    </EntityDirectoryPage>
</template>
