<script setup lang="ts">
import { ROOM_ICON } from './roomIcon';
import { computed } from 'vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { __ } from '@/composables/useTranslation';
import { store, update, destroy } from '@/routes/rooms';
import type { RoomContext, RoomRow } from '@/types/rooms';

const props = defineProps<{
    context: RoomContext;
    row: RoomRow | null;
    removing: boolean;
    detail?: boolean;
    locationId?: number | null;
    floorId?: number | null;
}>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.row ? 'edit' : 'create'));
const schema = computed(() =>
    props.row && !props.row.edit ? null : props.context.formSchemas[mode.value],
);
const initial = computed(
    () =>
        props.row?.edit ?? {
            floor_id:
                props.floorId ??
                props.context.floorOptions.find(
                    (floor) =>
                        !props.locationId ||
                        floor.locationId === props.locationId,
                )?.id ??
                null,
            friendly_name: '',
            room_number: null,
            url: '',
            description: '',
            dimension: null,
            icon: ROOM_ICON,
            is_active: true,
            is_default: false,
            image: null,
            image_header: null,
        },
);
const url = computed(() => {
    const organization = props.context.organization.id;
    if (!props.row) return store.url(organization);
    const args = { organization, room: props.row.id };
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
        :title="__('room.' + (row ? 'edit_title' : 'create_title'))"
        :description="row?.name ?? context.organization.name"
        :icon="row?.icon ?? ROOM_ICON"
        icon-field="icon"
        :icon-copy="context.iconCopy"
        :logo-copy="photos"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        id-prefix="room"
    />
</template>
