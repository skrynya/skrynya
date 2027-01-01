<script setup lang="ts">
import { bulk } from '@/routes/items';
import { computed } from 'vue';
import SelectedBulkActions from '@/components/directory/SelectedBulkActions.vue';
import { __ } from '@/composables/useTranslation';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import ItemCard from '@/components/items/ItemCard.vue';
import ItemModal from '@/components/items/ItemModal.vue';
import ItemQuickPlacementDialog from '@/components/items/ItemQuickPlacementDialog.vue';
import DirectorySelectionToolbar from '@/components/directory/DirectorySelectionToolbar.vue';
import { useItemDirectory } from '@/components/items/useItemDirectory';
import { useItemDraftSelection } from '@/components/items/useItemDraftSelection';
import { useItemDirectoryActions } from '@/components/items/useItemDirectoryActions';
import type { ItemDirectoryProps } from '@/types/items';

const props = defineProps<ItemDirectoryProps>();
const bulkConfig = computed(() => ({
    organizationId: props.organization.id,
    url: bulk.url(props.organization.id),
    canEdit: props.canEdit,
    canDelete: props.canDelete,
    schema: props.formSchemas.edit,
    fields: props.bulkFields ?? [],
}));
const { config, filters, search, sort, filter, reset } =
    useItemDirectory(props);
const {
    pageIds,
    selectedIds,
    reviewHref,
    busy,
    error,
    isSelected,
    selectMany,
    toggle,
    clear,
} = useItemDraftSelection(props);
const {
    editor,
    placement,
    showEditor,
    actionsFor,
    performAction,
    addPrintSelection,
} = useItemDirectoryActions(props);
</script>

<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :bulk="canPrepareContainer ? undefined : bulkConfig"
        :page="records"
        @create="showEditor(null)"
        @search="search"
        @sort="sort"
        @filter="filter"
        @reset-filters="reset"
    >
        <template #toolbar>
            <DirectorySelectionToolbar
                v-if="canPrepareContainer"
                :page-ids="pageIds"
                :selected-ids="selectedIds"
                :review-href="reviewHref"
                :busy="busy"
                :error="error"
                @toggle-page="selectMany"
                @clear="clear"
            />
            <SelectedBulkActions
                v-if="canPrepareContainer"
                :config="bulkConfig"
                :ids="selectedIds"
                :busy="busy"
            />
            <Button
                v-if="selectedIds.length"
                size="sm"
                variant="outline"
                @click="addPrintSelection(selectedIds)"
                ><DynamicIcon name="printer" />{{
                    __('stickers.add_queue')
                }}</Button
            >
        </template>
        <template #card="{ row: item, selection, toggleSelection }">
            <ItemCard
                :row="item"
                :editable="canEdit"
                :deletable="canDelete"
                :selectable="canPrepareContainer || selection.selectable"
                :selected="
                    canPrepareContainer
                        ? isSelected(item.id)
                        : selection.selected
                "
                :select-busy="canPrepareContainer ? busy : selection.selectBusy"
                :additional-actions="actionsFor(item)"
                @action="performAction(item, $event)"
                @select="
                    canPrepareContainer ? toggle(item.id) : toggleSelection()
                "
                @edit="showEditor(item)"
                @remove="showEditor(item, true)"
            />
        </template>
        <template #dialogs>
            <ItemQuickPlacementDialog
                v-if="placement.item"
                v-model:open="placement.open"
                :organization-id="organization.id"
                :item="placement.item"
                :destination="placement.destination"
            />
            <ItemModal
                v-model:open="editor.open"
                :context="props"
                :row="editor.row"
                :removing="editor.removing"
            />
        </template>
    </EntityDirectoryPage>
</template>
