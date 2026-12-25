<script setup lang="ts">
import { computed } from 'vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { __ } from '@/composables/useTranslation';
import { store, update, destroy } from '@/routes/floors';
import type { FloorContext, FloorRow } from '@/types/floors';

const props = defineProps<{
    context: FloorContext;
    row: FloorRow | null;
    removing: boolean;
    detail?: boolean;
    locationId?: number | null;
}>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.row ? 'edit' : 'create'));
const schema = computed(() =>
    props.row && !props.row.edit ? null : props.context.formSchemas[mode.value],
);
const initial = computed(
    () =>
        props.row?.edit ?? {
            location_id:
                props.locationId ??
                props.context.locationOptions[0]?.id ??
                null,
            floor_number: '',
            display_label: '',
            image: null,
            image_header: null,
        },
);
const url = computed(() => {
    const organization = props.context.organization.id;
    if (!props.row) return store.url(organization);
    const args = { organization, floor: props.row.id };
    return props.removing
        ? destroy.url(args)
        : update.url(args, { query: { detail: props.detail ? 1 : undefined } });
});
const photos = computed(() => ({
    choose: __('location.choose_image'),
    remove: __('location.remove_image'),
    invalid: __('location.invalid_image'),
}));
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
        :initial-values="initial"
        :translation-fields="context.translationFields"
        :initial-translations="row?.editTranslations ?? {}"
        :media-previews="{
            image: row?.image ?? null,
            image_header: row?.imageHeader ?? null,
        }"
        :url="url"
        :method="row ? 'patch' : 'post'"
        :title="__('floor.' + (row ? 'edit_title' : 'create_title'))"
        :description="row?.name ?? context.organization.name"
        icon="layers"
        :logo-copy="photos"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        id-prefix="floor"
    />
</template>
