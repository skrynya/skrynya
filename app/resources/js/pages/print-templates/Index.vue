<script setup lang="ts">
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import PrintTemplateCard from '@/components/print-templates/PrintTemplateCard.vue';
import PrintTemplatePaletteDialog from '@/components/print-templates/PrintTemplatePaletteDialog.vue';
import PrintTemplateEditor from '@/components/print-templates/PrintTemplateEditor.vue';
import PrintTemplateToolbar from '@/components/print-templates/PrintTemplateToolbar.vue';
import { usePrintTemplateDirectory } from '@/components/print-templates/usePrintTemplateDirectory';
import {
    usePrintTemplateDialogs,
    printTemplateDeleteDefinition,
} from '@/components/print-templates/usePrintTemplateDialogs';
import type { PrintTemplateDirectoryProps } from '@/types/print-templates';

const props = defineProps<PrintTemplateDirectoryProps>();
const { filters, config, search } = usePrintTemplateDirectory(props);
const { editor, paletteEditor, edit, remove, action, removeUrl } =
    usePrintTemplateDialogs(props);
</script>
<template>
    <EntityDirectoryPage
        v-model:query="filters.search"
        :config="config"
        :page="templates"
        @create="edit()"
        @search="search"
    >
        <template #toolbar
            ><PrintTemplateToolbar
                v-model:entity-type="filters.entity_type"
                v-model:printer-type="filters.printer_type"
                @change="search"
        /></template>
        <template #card="{ row }"
            ><PrintTemplateCard
                :row="row"
                :can-create="canCreate"
                :can-edit="canEdit"
                :can-delete="canDelete"
                @edit="edit(row)"
                @remove="remove(row)"
                @action="action(row, $event)"
        /></template>
        <template #dialogs>
            <PrintTemplateEditor
                v-if="!editor.removing"
                v-model:open="editor.open"
                :organization-id="organization.id"
                :template="editor.row"
                :palette="palette"
            />
            <DeleteConfirmationDialog
                v-else-if="editor.row"
                v-model:open="editor.open"
                :definition="printTemplateDeleteDefinition"
                :name="editor.row.name"
                :url="removeUrl"
            />
            <PrintTemplatePaletteDialog
                v-if="paletteEditor.row && canEdit"
                v-model:open="paletteEditor.open"
                :organization-id="organization.id"
                :template="paletteEditor.row"
                :palette="palette"
            />
        </template>
    </EntityDirectoryPage>
</template>
