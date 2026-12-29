<script setup lang="ts">
import FormDialog from '@/components/forms/FormDialog.vue';
import SchemaSelectField from '@/components/forms/SchemaSelectField.vue';
import InputField from '@/components/forms/InputField.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { ItemRow, PlacementDestination } from '@/types/items';
import { useQuickPlacement } from './useQuickPlacement';

const props = defineProps<{
    organizationId: number;
    item: Pick<ItemRow, 'id' | 'name'>;
    destination: PlacementDestination;
    fixedDestinationId?: number;
}>();
const open = defineModel<boolean>('open', { required: true });
const {
    data,
    loading,
    failed,
    busy,
    errors,
    form,
    title,
    destinationIcon,
    destinationField,
    identityRequired,
    identityField,
    identity,
    quantityValid,
    valid,
    setDestination,
    setIdentity,
    setQuantity,
    submit,
} = useQuickPlacement(props, open);
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="title"
        :description="item.name"
        :icon="destinationIcon"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :busy="busy"
        :submit-disabled="!valid || loading"
        @submit="submit"
    >
        <p
            v-if="loading"
            role="status"
            class="flex items-center gap-2 text-sm text-muted-foreground"
        >
            <DynamicIcon name="loader-2" class="size-4 animate-spin" />{{
                __('item.quick_placement_loading')
            }}
        </p>
        <p v-else-if="failed" role="alert" class="text-sm text-error-text">
            {{ __('item.quick_placement_error') }}
        </p>
        <template v-else-if="data">
            <p
                v-if="!data.item.eligible"
                class="flex items-start gap-2 rounded-lg border border-warning/20 bg-warning/10 p-3 text-sm text-warning-text"
                role="status"
            >
                <DynamicIcon name="alert-triangle" class="size-4 shrink-0" />{{
                    __(data.item.blockedReason ?? 'container.invalid_item')
                }}
            </p>
            <p
                v-else-if="!data.destinations.length"
                class="text-sm text-muted-foreground"
            >
                {{ __('item.quick_no_destinations') }}
            </p>
            <template v-else>
                <p class="text-sm text-muted-foreground">
                    {{ __('container.available') }}:
                    <span class="font-medium text-foreground"
                        >{{
                            Number(data.item.available).toLocaleString(
                                undefined,
                                { maximumFractionDigits: 4 },
                            )
                        }}
                        {{ data.item.unit }}</span
                    >
                </p>
                <SchemaSelectField
                    id="quick-placement-destination"
                    :field="destinationField"
                    :model-value="form.destination_id"
                    :disabled="busy || !!fixedDestinationId"
                    @update:model-value="setDestination"
                />
                <SchemaSelectField
                    v-if="identityRequired"
                    id="quick-placement-identity"
                    :field="identityField"
                    :model-value="identity"
                    :disabled="busy"
                    @update:model-value="setIdentity"
                />
                <InputField
                    id="quick-placement-quantity"
                    :label="__('item.placement_quantity')"
                    :model-value="form.quantity"
                    type="text"
                    :inputmode="data.item.fractional ? 'decimal' : 'numeric'"
                    :disabled="identityRequired || busy"
                    @update:model-value="setQuantity"
                    :error="
                        !quantityValid
                            ? __('container.invalid_quantity')
                            : undefined
                    "
                />
            </template>
        </template>
        <p
            v-for="message in errors"
            :key="message"
            role="alert"
            class="text-sm text-error-text"
        >
            {{ message }}
        </p>
    </FormDialog>
</template>
