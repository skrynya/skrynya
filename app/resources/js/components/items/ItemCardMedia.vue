<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import DirectoryCardCheckbox from '@/components/directory/DirectoryCardCheckbox.vue';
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
    <DirectoryCardCheckbox
        v-if="selectable"
        :name="row.name"
        :selected="selected"
        :disabled="selectBusy"
        class="absolute top-2 left-2"
        @select="$emit('select')"
    />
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
