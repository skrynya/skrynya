<script setup lang="ts">
import { computed } from 'vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import { excludeSchemaOption } from '@/components/forms/schemaOptionAvailability';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { __ } from '@/composables/useTranslation';
import type { CatalogContext, CatalogRow } from '@/types/catalog';
import { catalogRoutes } from './catalogRoutes';

const props = defineProps<{
    context: CatalogContext;
    row: CatalogRow | null;
    removing: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.row ? 'edit' : 'create'));
const schema = computed(() =>
    excludeSchemaOption(
        props.context.formSchemas[mode.value],
        'parent_id',
        props.row?.id ?? null,
    ),
);
const url = computed(() => {
    const routes = catalogRoutes(props.context.kind);
    const organization = props.context.organization.id;
    if (!props.row) return routes.store.url(organization);
    const args = { organization, record: props.row.id };
    return props.removing ? routes.destroy.url(args) : routes.update.url(args);
});
</script>
<template>
    <DeleteConfirmationDialog
        v-if="removing && row && context.deleteDialog"
        v-model:open="open"
        :definition="context.deleteDialog"
        :name="row.name"
        :url="url"
    />
    <SchemaFormDialog
        v-else-if="
            !removing && (row ? context.canEdit && row.edit : context.canCreate)
        "
        v-model:open="open"
        :schema="schema"
        :mode="mode"
        :initial-values="row?.edit ?? context.initialValues"
        :translation-fields="context.translationFields"
        :initial-translations="row?.editTranslations ?? {}"
        :url="url"
        :method="row ? 'patch' : 'post'"
        :title="
            __(
                'catalog.' +
                    context.entity +
                    '.' +
                    (row ? 'edit_title' : 'create_title'),
            )
        "
        :description="row?.name ?? context.organization.name"
        :icon="row?.icon ?? context.icon"
        icon-field="icon"
        :icon-copy="context.iconCopy"
        :logo-copy="context.logoCopy"
        :media-previews="{ image: row?.image ?? null }"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :id-prefix="context.entity"
        wide
    />
</template>
