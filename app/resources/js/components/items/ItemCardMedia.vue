<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import type { ItemCardRow } from '@/types/items';

defineProps<{
    row: Pick<ItemCardRow, 'name' | 'href' | 'image' | 'imageHeader' | 'icon'>;
    selectable?: boolean;
    selected?: boolean;
    selectBusy?: boolean;
}>();
defineEmits<{ select: [] }>();
</script>
<template>
    <Button
        v-if="selectable"
        type="button"
        role="checkbox"
        size="icon-lg"
        :variant="selected ? 'default' : 'outline'"
        :disabled="selectBusy"
        :aria-checked="!!selected"
        :aria-label="__('item.select_named', { name: row.name })"
        :title="
            __(selected ? 'item.deselect_named' : 'item.select_named', {
                name: row.name,
            })
        "
        class="absolute top-2 left-2 z-10 rounded-lg shadow-sm"
        :class="selected ? '' : 'bg-card text-muted-foreground'"
        @click="$emit('select')"
    >
        <DynamicIcon
            :name="selected ? 'square-check' : 'square'"
            class="size-5"
        />
    </Button>
    <Link
        :href="row.href"
        class="relative grid aspect-video place-items-center overflow-hidden border-b border-border bg-muted/40"
    >
        <img
            v-if="row.image || row.imageHeader"
            :src="row.image ?? row.imageHeader ?? ''"
            alt=""
            class="absolute inset-0 size-full object-contain p-2"
            loading="lazy"
        />
        <DynamicIcon
            v-else
            :name="row.icon || 'package'"
            class="size-12 text-muted-foreground"
        />
    </Link>
</template>
