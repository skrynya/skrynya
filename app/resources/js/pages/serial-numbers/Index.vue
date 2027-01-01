<script setup lang="ts">
import { bulk } from '@/routes/serial-numbers';
import { router } from '@inertiajs/vue3';
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import { useDirectoryEditor } from '@/components/directory/useDirectoryEditor';
import SerialCard from '@/components/serial-numbers/SerialCard.vue';
import SerialDialog from '@/components/serial-numbers/SerialDialog.vue';
import { useSerialDirectory } from '@/components/serial-numbers/useSerialDirectory';
import type { SerialIndex, SerialRow } from '@/types/serial-numbers';

const props = defineProps<SerialIndex>();
const { config, filters, search, filter, sort, reset } =
    useSerialDirectory(props);
const { editor, showEditor } = useDirectoryEditor<SerialRow>(props);
</script>
<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :bulk="{
            organizationId: organization.id,
            url: bulk.url(organization.id),
            canEdit,
            canDelete,
            schema: props.bulkSchema,
            fields: props.bulkFields ?? [],
        }"
        :page="records"
        @create="showEditor(null)"
        @search="search"
        @filter="filter"
        @sort="sort"
        @reset-filters="reset"
    >
        <template #card="{ row, selection, toggleSelection }">
            <SerialCard
                :row="row"
                v-bind="selection"
                @select="toggleSelection"
                :organization-id="organization.id"
                :editable="canEdit"
                :deletable="canDelete"
                @edit="router.get(row.href, { edit: 1 })"
                @remove="showEditor(row, true)"
            />
        </template>
        <template #dialogs>
            <SerialDialog
                v-model:open="editor.open"
                :context="props"
                :row="editor.row"
                :removing="editor.removing"
            />
        </template>
    </EntityDirectoryPage>
</template>
