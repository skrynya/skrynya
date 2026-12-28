<script setup lang="ts">
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import ItemCardMedia from './ItemCardMedia.vue';
import ItemCardIdentity from './ItemCardIdentity.vue';
import ItemCardBadges from './ItemCardBadges.vue';
import type { ItemCardRow } from '@/types/items';
import type { DirectoryRowAction } from '@/types/ui';

defineProps<{
    row: ItemCardRow;
    editable: boolean;
    deletable: boolean;
    selectable?: boolean;
    selected?: boolean;
    selectBusy?: boolean;
    quantityLabel?: string;
    additionalActions?: DirectoryRowAction[];
}>();
defineEmits<{ edit: []; remove: []; select: []; action: [key: string] }>();
</script>
<template>
    <article
        class="relative flex min-w-0 flex-col overflow-hidden rounded-xl border bg-card shadow-sm"
        :class="
            selected ? 'border-brand ring-1 ring-brand/30' : 'border-border'
        "
    >
        <ItemCardMedia
            :row="row"
            :selectable="selectable"
            :selected="selected"
            :select-busy="selectBusy"
            @select="$emit('select')"
        />
        <div class="flex flex-1 flex-col gap-3 p-4">
            <div class="flex items-start justify-between gap-3">
                <ItemCardIdentity :row="row" />
                <slot name="actions">
                    <DirectoryRowActions
                        :name="row.name"
                        :editable="editable"
                        :deletable="deletable"
                        :additional-actions="additionalActions"
                        responsive
                        @action="$emit('action', $event)"
                        @edit="$emit('edit')"
                        @remove="$emit('remove')"
                    />
                </slot>
            </div>
            <ItemCardBadges :row="row" :quantity-label="quantityLabel" />
            <slot name="footer" />
        </div>
    </article>
</template>
