<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import type { ItemCardRow } from '@/types/items';

defineProps<{
    row: Pick<
        ItemCardRow,
        | 'variantGroupId'
        | 'bundleMode'
        | 'itemType'
        | 'quantity'
        | 'unit'
        | 'ean'
    >;
    quantityLabel?: string;
}>();
</script>
<template>
    <div class="flex flex-wrap gap-2">
        <Badge v-if="row.variantGroupId" variant="outline"
            ><DynamicIcon name="layers" class="size-3.5" />{{
                __('item.variant')
            }}</Badge
        >
        <Badge v-if="row.bundleMode" variant="outline"
            ><DynamicIcon name="boxes" class="size-3.5" />{{
                __('item.bundle_' + row.bundleMode)
            }}</Badge
        >
        <Badge v-if="row.itemType" variant="outline">{{ row.itemType }}</Badge>
        <Badge :variant="'outline'" class="gap-1.5"
            ><DynamicIcon name="boxes" class="size-3.5" />{{
                quantityLabel ?? __('item.quantity')
            }}:
            {{
                Number(row.quantity).toLocaleString(undefined, {
                    maximumFractionDigits: 4,
                })
            }}
            {{ row.unit }}</Badge
        >
        <Badge v-if="row.ean" variant="outline" class="gap-1.5"
            ><DynamicIcon name="barcode" class="size-3.5" />{{ row.ean }}</Badge
        >
    </div>
</template>
