<script setup lang="ts">
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormDialog from '@/components/forms/FormDialog.vue';
import InputField from '@/components/forms/InputField.vue';
import { quantity } from '@/routes/equipments/shelves';
import { __ } from '@/composables/useTranslation';
import {
    normalizePlacementQuantity,
    placementQuantityError,
} from '@/lib/placementQuantity';
import type { ShelfRoute } from '@/types/shelves';
import type { ContainerContentRow } from '@/types/containers';
const props = defineProps<{ target: ShelfRoute; row: ContainerContentRow }>();
const open = defineModel<boolean>('open', { required: true });
const form = useForm({ quantity: props.row.quantity });
watch(
    () => [open.value, props.row.placementId, props.row.quantity],
    () => {
        form.quantity = props.row.quantity;
        form.clearErrors();
    },
);
const invalid = computed(() =>
    placementQuantityError(
        { available: '9999.9999', fractional: !!props.row.fractional },
        form.quantity,
    ),
);
function submit() {
    if (invalid.value || form.processing || !props.row.canEditQuantity) return;
    form.patch(
        quantity.url({ ...props.target, placement: props.row.placementId }),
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
        :title="__('equipment.edit_placement_quantity')"
        :description="row.name"
        icon="boxes"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :submit-disabled="!!invalid"
        :busy="form.processing"
        @submit="submit"
    >
        <InputField
            id="shelf-quantity"
            :label="__('container.placed_quantity')"
            type="text"
            :inputmode="row.fractional ? 'decimal' : 'numeric'"
            :model-value="form.quantity"
            :error="form.errors.quantity || (invalid ? __(invalid) : undefined)"
            @update:model-value="
                form.quantity = normalizePlacementQuantity($event)
            "
        />
    </FormDialog>
</template>
