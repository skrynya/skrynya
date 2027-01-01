<script setup lang="ts">
import { bulk } from '@/routes/equipments';
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import EquipmentCard from '@/components/equipment/EquipmentCard.vue';
import EquipmentModal from '@/components/equipment/EquipmentModal.vue';
import { useFilteredCardDirectory } from '@/components/directory/useFilteredCardDirectory';
import { useDirectoryEditor } from '@/components/directory/useDirectoryEditor';
import { __ } from '@/composables/useTranslation';
import { index, organization } from '@/routes/equipments';
import type { EquipmentDirectoryProps, EquipmentRow } from '@/types/equipment';
const props = defineProps<EquipmentDirectoryProps>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'equipments', href: index() }] },
});
const { filters, config, search, sort, filter, reset } =
    useFilteredCardDirectory(props, {
        entity: 'equipment',
        icon: 'archive',
        href: (id) => organization.url(id),
        sortLabel: (v) => __('location.sort.' + v),
    });
const { editor, showEditor } = useDirectoryEditor<EquipmentRow>(props);
</script>
<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :bulk="{
            organizationId: props.organization.id,
            url: bulk.url(props.organization.id),
            canEdit,
            canDelete,
            schema: props.formSchemas.edit,
            fields: props.bulkFields ?? [],
        }"
        :page="equipments"
        @create="showEditor(null)"
        @search="search"
        @sort="sort"
        @filter="filter"
        @reset-filters="reset"
    >
        <template #card="{ row, selection, toggleSelection }"
            ><EquipmentCard
                :row="row"
                v-bind="selection"
                @select="toggleSelection"
                :can-edit="canEdit"
                :can-delete="canDelete"
                @edit="showEditor(row)"
                @remove="showEditor(row, true)"
        /></template>
        <template #dialogs
            ><EquipmentModal
                v-model:open="editor.open"
                :context="props"
                :row="editor.row"
                :removing="editor.removing"
        /></template>
    </EntityDirectoryPage>
</template>
