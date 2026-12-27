<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import FormDialog from '@/components/forms/FormDialog.vue';
import SchemaSelectField from '@/components/forms/SchemaSelectField.vue';
import InputField from '@/components/forms/InputField.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import { place, unplace } from '@/routes/items';
import type { ItemDetailProps } from '@/types/items';
import type { SchemaField, SchemaValue } from '@/types/form-schema';

const props = defineProps<
    Pick<
        ItemDetailProps,
        | 'organization'
        | 'record'
        | 'rooms'
        | 'canPlace'
        | 'serialized'
        | 'allowsFractionalQuantity'
        | 'roomOptions'
        | 'serialOptions'
        | 'bundleInstanceOptions'
    > & { trackedBundle: boolean }
>();
const open = ref(false);
const removing = ref<ItemDetailProps['rooms'][number] | null>(null);
const removeOpen = ref(false);
const form = useForm<{
    room_id: number | null;
    quantity: string;
    serial_number_id: number | null;
    bundle_instance_id: number | null;
}>({
    room_id: null,
    quantity: '1',
    serial_number_id: null,
    bundle_instance_id: null,
});
function selector(
    key: string,
    label: string,
    options: ItemDetailProps['roomOptions'],
): SchemaField {
    return {
        key,
        label,
        options,
        component: 'select',
        order: 0,
        required: true,
        readOnly: false,
        disabled: false,
        translatable: false,
        group: 'general',
        placeholder: null,
        description: null,
        props: {},
    };
}
const roomField = computed(() =>
    selector('room_id', __('item.room'), props.roomOptions),
);
const serialField = computed(() =>
    selector('serial_number_id', __('item.serial_number'), props.serialOptions),
);
const instanceField = computed(() =>
    selector(
        'bundle_instance_id',
        __('item.bundle_instance'),
        props.bundleInstanceOptions,
    ),
);
function setRoom(value: SchemaValue) {
    form.room_id = value == null ? null : Number(value);
}
function setSerial(value: SchemaValue) {
    form.serial_number_id = value == null ? null : Number(value);
}
function show() {
    form.reset();
    form.clearErrors();
    open.value = true;
}
function submit() {
    form.post(
        place.url({
            organization: props.organization.id,
            item: props.record.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                open.value = false;
            },
        },
    );
}
function remove(row: ItemDetailProps['rooms'][number]) {
    removing.value = row;
    removeOpen.value = true;
}
const removeDefinition = {
    titleKey: 'item.unplace',
    descriptionKey: 'item.unplace_confirm',
    noticeKeys: [],
    icon: 'trash-2',
    confirmLabelKey: 'item.unplace',
    cancelLabelKey: 'access.cancel',
    passwordLabelKey: null,
};
</script>
<template>
    <section class="rounded-xl border border-border bg-card p-4 sm:p-5">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="font-semibold">{{ __('item.rooms') }}</h2>
            <Button
                v-if="canPlace"
                size="sm"
                variant="outline"
                type="button"
                @click="show"
                ><DynamicIcon name="plus" />{{ __('item.place') }}</Button
            >
        </div>
        <div v-if="rooms.length" class="divide-y divide-border">
            <div
                v-for="room in rooms"
                :key="room.placementId"
                class="flex items-center justify-between gap-3 py-3 text-sm"
            >
                <Link :href="room.href" class="min-w-0 hover:text-brand"
                    ><span class="block font-medium">{{ room.name }}</span
                    ><span class="text-muted-foreground">{{
                        room.path
                    }}</span></Link
                >
                <span class="ml-auto text-right tabular-nums"
                    >{{ room.quantity
                    }}<small
                        v-if="room.bundleInstanceId"
                        class="block text-muted-foreground"
                        >#{{ room.bundleInstanceId }}</small
                    ></span
                >
                <Button
                    v-if="canPlace"
                    size="icon"
                    variant="ghost"
                    type="button"
                    :aria-label="__('item.unplace')"
                    class="text-destructive"
                    @click="remove(room)"
                    ><DynamicIcon name="trash-2"
                /></Button>
            </div>
        </div>
        <p v-else class="text-sm text-muted-foreground">
            {{ __('floor.no_records') }}
        </p>
        <FormDialog
            v-model:open="open"
            :title="__('item.place')"
            :description="record.name"
            icon="package"
            :cancel-label="__('access.cancel')"
            :submit-label="__('access.save')"
            :busy="form.processing"
            :submit-disabled="
                !form.room_id ||
                (serialized && !form.serial_number_id) ||
                (trackedBundle && !form.bundle_instance_id)
            "
            @submit="submit"
        >
            <div class="space-y-4">
                <SchemaSelectField
                    id="placement-room"
                    :field="roomField"
                    :model-value="form.room_id"
                    :error="form.errors.room_id"
                    @update:model-value="setRoom"
                />
                <SchemaSelectField
                    v-if="serialized"
                    id="placement-serial"
                    :field="serialField"
                    :model-value="form.serial_number_id"
                    :error="form.errors.serial_number_id"
                    @update:model-value="setSerial"
                />
                <SchemaSelectField
                    v-if="trackedBundle"
                    id="placement-instance"
                    :field="instanceField"
                    :model-value="form.bundle_instance_id"
                    :error="form.errors.bundle_instance_id"
                    @update:model-value="
                        form.bundle_instance_id =
                            $event == null ? null : Number($event)
                    "
                />
                <InputField
                    id="placement-qty"
                    :model-value="form.quantity"
                    @update:model-value="form.quantity = String($event)"
                    :label="__('item.placement_quantity')"
                    type="number"
                    :min="allowsFractionalQuantity ? 0.0001 : 1"
                    :step="allowsFractionalQuantity ? 0.0001 : 1"
                    :disabled="serialized || trackedBundle"
                    :error="form.errors.quantity"
                />
            </div>
        </FormDialog>
        <DeleteConfirmationDialog
            v-if="removing"
            v-model:open="removeOpen"
            :definition="removeDefinition"
            :name="removing.name"
            :url="
                unplace.url({
                    organization: organization.id,
                    item: record.id,
                    placement: removing.placementId,
                })
            "
        />
    </section>
</template>
