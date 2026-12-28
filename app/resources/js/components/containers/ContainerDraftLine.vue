<script setup lang="ts">
import ItemCard from '@/components/items/ItemCard.vue';
import ContainerDraftFields from './ContainerDraftFields.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import type { DraftLine, DraftRow } from '@/types/containers';

defineProps<{ row: DraftRow; busy: boolean }>();
const line = defineModel<DraftLine>({ required: true });
defineEmits<{ remove: [] }>();
</script>
<template>
    <ItemCard
        v-if="row.card"
        :row="row.card"
        :editable="false"
        :deletable="false"
    >
        <template #actions>
            <Button
                variant="outline"
                size="icon-sm"
                :disabled="busy"
                :aria-label="__('container.deselect_item')"
                :title="__('container.deselect_item')"
                @click="$emit('remove')"
            >
                <DynamicIcon name="x" />
            </Button>
        </template>
        <template #footer>
            <ContainerDraftFields v-model="line" :row="row" :busy="busy" />
        </template>
    </ItemCard>
    <article
        v-else
        class="flex items-start justify-between gap-3 rounded-xl border border-border bg-card p-4"
    >
        <div class="flex items-center gap-2 text-muted-foreground">
            <DynamicIcon name="package-x" />{{ row.name }}
        </div>
        <Button
            variant="outline"
            size="icon-sm"
            :disabled="busy"
            :aria-label="__('container.deselect_item')"
            @click="$emit('remove')"
            ><DynamicIcon name="x"
        /></Button>
    </article>
</template>
