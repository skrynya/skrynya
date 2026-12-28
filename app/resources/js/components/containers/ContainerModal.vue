<script setup lang="ts">
import { computed } from 'vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import { excludeSchemaOption } from '@/components/forms/schemaOptionAvailability';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { __ } from '@/composables/useTranslation';
import { store, update, destroy, draftStore } from '@/routes/containers';
import type {
    ContainerContext,
    ContainerRow,
    DraftLine,
} from '@/types/containers';

const props = defineProps<{
    context: ContainerContext;
    row?: ContainerRow | null;
    removing?: boolean;
    draftLines?: DraftLine[];
}>();
defineEmits<{ success: [] }>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.row ? 'edit' : 'create'));
const schema = computed(() =>
    excludeSchemaOption(
        props.context.formSchemas[mode.value],
        'parent',
        props.row ? `container:${props.row.id}` : null,
    ),
);
const url = computed(() => {
    const organization = props.context.organization.id;
    if (props.draftLines) return draftStore.url(organization);
    if (!props.row) return store.url(organization);
    const args = { organization, container: props.row.id };
    return props.removing ? destroy.url(args) : update.url(args);
});
const title = computed(() =>
    __(
        props.row
            ? 'container.edit_title'
            : props.draftLines
              ? 'container.create_from_draft'
              : 'container.create_title',
    ),
);
</script>
<template>
    <DeleteConfirmationDialog
        v-if="removing && row && context.canDelete && context.deleteDialog"
        v-model:open="open"
        :definition="context.deleteDialog"
        :name="row.name"
        :url="url"
    />
    <SchemaFormDialog
        v-else-if="!removing && (row ? context.canEdit : context.canCreate)"
        v-model:open="open"
        :schema="schema"
        :mode="mode"
        :initial-values="row?.edit ?? context.initialValues"
        :translation-fields="context.translationFields"
        :initial-translations="row?.editTranslations ?? {}"
        :media-previews="{
            image: row?.image ?? null,
            image_header: row?.imageHeader ?? null,
        }"
        :url="url"
        :method="row ? 'patch' : 'post'"
        :title="title"
        :description="row?.name ?? context.organization.name"
        :icon="row?.icon ?? 'box'"
        :logo-copy="context.logoCopy"
        :extra-payload="draftLines ? { contents: draftLines } : undefined"
        @success="$emit('success')"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        id-prefix="container"
    />
</template>
