<script setup lang="ts">
import { computed } from 'vue';
import InputField from '@/components/forms/InputField.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import ContainerDraftIdentityField from './ContainerDraftIdentityField.vue';
import { draftQuantityError, updateDraftQuantity } from './draftLineState';
import { __ } from '@/composables/useTranslation';
import type { DraftLine, DraftRow } from '@/types/containers';

const props = defineProps<{ row: DraftRow; busy: boolean }>();
const line = defineModel<DraftLine>({ required: true });
const quantityError = computed(() => {
    const error = draftQuantityError(props.row, line.value.quantity);
    if (
        error === 'container.invalid_quantity' &&
        (props.row.serialized || props.row.tracked)
    ) {
        return undefined;
    }
    return error ? __(error) : undefined;
});
</script>
<template>
    <div class="mt-auto space-y-3 border-t border-border pt-3">
        <div
            v-if="!row.eligible || Number(row.available) <= 0"
            class="flex items-start gap-2 rounded-lg border border-warning/20 bg-warning/10 p-3 text-xs text-warning-text"
        >
            <DynamicIcon name="alert-triangle" class="mt-0.5 size-4 shrink-0" />
            <p>
                {{
                    __(
                        row.blockedReason ??
                            (row.eligible
                                ? 'container.no_stock'
                                : 'container.invalid_item'),
                    )
                }}
            </p>
        </div>
        <template v-else>
            <p class="text-sm text-muted-foreground">
                {{ __('container.available') }}:
                <span class="font-medium text-foreground"
                    >{{
                        Number(row.available).toLocaleString(undefined, {
                            maximumFractionDigits: 4,
                        })
                    }}
                    {{ row.unit }}</span
                >
            </p>
            <ContainerDraftIdentityField
                v-if="row.serialized || row.tracked"
                v-model="line"
                :row="row"
                :busy="busy"
                :error="quantityError"
            />
            <InputField
                v-else
                :id="'container-draft-' + row.id"
                :label="__('container.quantity')"
                :model-value="line.quantity"
                :error="quantityError"
                type="text"
                :inputmode="row.fractional ? 'decimal' : 'numeric'"
                :disabled="busy"
                @update:model-value="line = updateDraftQuantity(line, $event)"
            />
        </template>
    </div>
</template>
