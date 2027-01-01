<script setup lang="ts">
import EntityQrButton from '@/components/stickers/EntityQrButton.vue';
import PrintQueueButton from '@/components/stickers/PrintQueueButton.vue';
import { computed, ref, shallowRef } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import FormDialog from '@/components/forms/FormDialog.vue';
import InputField from '@/components/forms/InputField.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import DirectoryPagination from '@/components/directory/DirectoryPagination.vue';
import { __ } from '@/composables/useTranslation';
import { addSerial, removeSerial, show as showItem } from '@/routes/items';
import { show as showSerial } from '@/routes/serial-numbers';
import type { ItemDetailProps } from '@/types/items';

const props =
    defineProps<
        Pick<
            ItemDetailProps,
            | 'organization'
            | 'record'
            | 'serials'
            | 'canAddSerial'
            | 'canRemoveSerial'
        >
    >();
const page = usePage();
const selectedSerial = computed(() =>
    Number(
        new URL(page.url, 'https://local.invalid').searchParams.get('serial'),
    ),
);
const open = ref(false);
const removeOpen = ref(false);
const removing = shallowRef<
    NonNullable<ItemDetailProps['serials']>['data'][number] | null
>(null);
const form = useForm({ serial_number: '' });
function show() {
    form.resetAndClearErrors();
    open.value = true;
}
function submit() {
    form.post(
        addSerial.url({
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
const definition = {
    titleKey: 'item.remove_serial',
    descriptionKey: 'item.remove_serial_confirm',
    noticeKeys: [],
    icon: 'trash-2',
    confirmLabelKey: 'item.remove_serial',
    cancelLabelKey: 'access.cancel',
    passwordLabelKey: null,
};
</script>
<template>
    <section
        v-if="serials"
        class="rounded-xl border border-border bg-card p-4 sm:p-5"
    >
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="font-semibold">{{ __('item.serial_numbers') }}</h2>
            <Button
                v-if="canAddSerial"
                size="sm"
                variant="outline"
                type="button"
                @click="show"
                ><DynamicIcon name="plus" />{{ __('item.add_serial') }}</Button
            >
        </div>
        <div v-if="serials.data.length" class="divide-y divide-border">
            <div
                v-for="serial in serials.data"
                :key="serial.id"
                class="flex items-center justify-between gap-3 py-3 text-sm"
                :class="
                    selectedSerial === serial.id
                        ? 'rounded-lg bg-brand-tint/10 px-2 ring-1 ring-brand/30'
                        : ''
                "
            >
                <Link
                    :href="
                        showSerial.url({
                            organization: organization.id,
                            serial: serial.id,
                        })
                    "
                    class="font-mono break-all hover:text-brand"
                    >{{ serial.serial_number }}</Link
                >
                <div class="ml-auto text-right text-muted-foreground">
                    {{ __('item.serial_status.' + serial.status) }}
                    <Link
                        v-if="serial.bundle_item_id"
                        :href="
                            showItem.url({
                                organization: organization.id,
                                item: serial.bundle_item_id,
                            })
                        "
                        class="block text-xs text-brand hover:underline"
                        >{{ __('item.bundle_instance') }} #{{
                            serial.bundle_instance_id
                        }}</Link
                    >
                </div>
                <EntityQrButton
                    compact
                    :organization-id="organization.id"
                    :record="{ type: 'serial_number', id: serial.id }"
                />
                <PrintQueueButton
                    compact
                    :organization-id="organization.id"
                    :record="{ type: 'serial_number', id: serial.id }"
                />
                <Button
                    v-if="canRemoveSerial && serial.status === 'available'"
                    variant="ghost"
                    size="icon"
                    :aria-label="__('item.remove_serial')"
                    type="button"
                    class="text-destructive"
                    @click="
                        removing = serial;
                        removeOpen = true;
                    "
                    ><DynamicIcon name="trash-2"
                /></Button>
            </div>
        </div>
        <p v-else class="text-sm text-muted-foreground">
            {{ __('floor.no_records') }}
        </p>
        <DirectoryPagination :page="serials" />
        <FormDialog
            v-model:open="open"
            :title="__('item.add_serial')"
            :description="record.name"
            icon="hash"
            :cancel-label="__('access.cancel')"
            :submit-label="__('access.save')"
            :busy="form.processing"
            :submit-disabled="!form.serial_number.trim()"
            @submit="submit"
        >
            <InputField
                id="serial-number"
                :model-value="form.serial_number"
                @update:model-value="form.serial_number = String($event)"
                :label="__('item.serial_number')"
                :error="form.errors.serial_number"
                required
                autofocus
            />
        </FormDialog>
        <DeleteConfirmationDialog
            v-if="removing"
            v-model:open="removeOpen"
            :definition="definition"
            :name="removing.serial_number"
            :url="
                removeSerial.url({
                    organization: organization.id,
                    item: record.id,
                    serial: removing.id,
                })
            "
        />
    </section>
</template>
