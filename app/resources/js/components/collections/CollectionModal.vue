<script setup lang="ts">
import { computed } from 'vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import { __ } from '@/composables/useTranslation';
import { store, update, destroy } from '@/routes/item-collections';
import type { CollectionContext, CollectionRow } from '@/types/collections';
const props = defineProps<{
    context: CollectionContext;
    row: CollectionRow | null;
    removing?: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.row ? 'edit' : 'create'));
const url = computed(() =>
    props.row
        ? update.url({
              organization: props.context.organization.id,
              collection: props.row.id,
          })
        : store.url(props.context.organization.id),
);
</script>
<template>
    <DeleteConfirmationDialog
        v-if="
            removing && row && context.canDelete && context.deleteConfirmation
        "
        v-model:open="open"
        :definition="context.deleteConfirmation"
        :name="row.name"
        :url="
            destroy.url({
                organization: context.organization.id,
                collection: row.id,
            })
        "
    />
    <SchemaFormDialog
        v-else-if="
            !removing && (row ? context.canEdit && row.edit : context.canCreate)
        "
        v-model:open="open"
        :schema="context.formSchemas[mode]"
        :mode="mode"
        :initial-values="
            row?.edit ?? {
                name: '',
                code: null,
                description: null,
                icon: 'disc',
                color: null,
                is_active: true,
                image: null,
                image_header: null,
            }
        "
        :initial-translations="row?.editTranslations ?? {}"
        :translation-fields="context.translationFields"
        :url="url"
        :method="row ? 'patch' : 'post'"
        :title="__(row ? 'collection.edit' : 'collection.create')"
        :description="row?.name ?? context.organization.name"
        icon="disc"
        icon-field="icon"
        :logo-copy="context.logoCopy"
        :media-previews="{
            image: row?.image ?? null,
            image_header: row?.imageHeader ?? null,
        }"
        :only-changed="!!row"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        id-prefix="collection"
    />
</template>
