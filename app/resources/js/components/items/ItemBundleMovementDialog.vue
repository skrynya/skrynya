<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormDialog from '@/components/forms/FormDialog.vue';
import InputField from '@/components/forms/InputField.vue';
import SchemaSelectField from '@/components/forms/SchemaSelectField.vue';
import BundleSerialPicker from './BundleSerialPicker.vue';
import { bundleMovementPayload, type BundleOperation } from './bundleMovement';
import { __ } from '@/composables/useTranslation';
import { assembleBundle, disassembleBundle } from '@/routes/items';
import type { BundleDetail } from '@/types/items';
import type { SchemaField } from '@/types/form-schema';

const props = defineProps<{
    organizationId: number;
    itemId: number;
    itemName: string;
    bundle: BundleDetail;
    operation: BundleOperation;
    allowed: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const routeArgs = computed(() => ({
    organization: props.organizationId,
    item: props.itemId,
}));
const movement = useForm<{
    quantity: string;
    instance_id: number | null;
}>({ quantity: '1', instance_id: null });
const assignedSerials = ref<Record<number, number[]>>({});
const serialComponents = computed(() =>
    props.bundle.components.filter((component) => component.serialized),
);
const instanceField = computed<SchemaField>(() => ({
    key: 'instance_id',
    component: 'select',
    label: __('item.bundle_instance'),
    order: 0,
    required: true,
    readOnly: false,
    disabled: false,
    translatable: false,
    group: 'general',
    placeholder: null,
    description: null,
    props: { optionAvatarFallback: 'package', searchable: true },
    options: props.bundle.instances
        .filter((instance) => !instance.placed)
        .map((instance) => ({
            value: instance.id,
            label: __('item.bundle_instance') + ' #' + instance.id,
            disabled: false,
        })),
}));

const movementErrors = computed(
    () => movement.errors as Record<string, string>,
);
watch(
    [open, () => props.operation],
    ([visible]) => {
        if (!visible) return;
        movement.quantity = '1';
        movement.instance_id = null;
        assignedSerials.value = {};
        movement.clearErrors();
    },
    { immediate: true },
);
const maxMovement = computed(() =>
    props.operation === 'assemble'
        ? props.bundle.assemble_limit
        : props.bundle.disassemble_limit,
);
const payload = computed(() =>
    bundleMovementPayload(
        props.bundle,
        props.operation,
        props.allowed,
        movement.quantity,
        assignedSerials.value,
        movement.instance_id,
    ),
);
const movementDisabled = computed(() => payload.value === null);
function submitMovement() {
    const data = payload.value;
    if (!data || movement.processing) return;
    movement
        .transform(() => data)
        .post(
            (props.operation === 'assemble'
                ? assembleBundle
                : disassembleBundle
            ).url(routeArgs.value),
            {
                preserveScroll: true,
                onSuccess: () => {
                    open.value = false;
                },
            },
        );
}
</script>
<template>
    <FormDialog
        v-model:open="open"
        :title="__('item.bundle_' + operation)"
        :description="itemName"
        icon="boxes"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :busy="movement.processing"
        :submit-disabled="movementDisabled"
        @submit="submitMovement"
    >
        <template v-if="bundle.tracked && operation === 'assemble'">
            <BundleSerialPicker
                v-for="component in serialComponents"
                :key="component.item_id"
                :organization-id="organizationId"
                :bundle-id="itemId"
                :component-id="component.item_id"
                :label="component.name"
                :required-count="Number(component.quantity)"
                :model-value="assignedSerials[component.item_id] ?? []"
                @update:model-value="
                    assignedSerials[component.item_id] = $event
                "
                :disabled="movement.processing"
            />
        </template>
        <SchemaSelectField
            v-else-if="bundle.tracked && operation === 'disassemble'"
            id="bundle-disassembly-instance"
            :field="instanceField"
            :model-value="movement.instance_id"
            @update:model-value="
                movement.instance_id = $event == null ? null : Number($event)
            "
            :error="movementErrors.instance_id"
        />
        <InputField
            v-else
            id="bundle-movement-count"
            v-model="movement.quantity"
            :label="__('item.quantity')"
            type="number"
            min="1"
            :max="maxMovement"
            step="1"
            required
            :error="movementErrors.quantity"
        />
        <p
            v-for="(error, key) in movementErrors"
            :key="key"
            v-show="key !== 'quantity'"
            class="text-sm text-error-text"
            role="alert"
        >
            {{ error }}
        </p></FormDialog
    >
</template>
