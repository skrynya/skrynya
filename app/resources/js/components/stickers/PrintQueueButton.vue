<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import { usePrintQueue, queueLimit } from './usePrintQueue';
import type { StickerIdentity } from '@/types/stickers';
const props = defineProps<{
    organizationId: number;
    record: StickerIdentity;
    compact?: boolean;
}>();
const queue = usePrintQueue(() => props.organizationId);
const selected = computed(() => queue.has(props.record));
const label = computed(() =>
    __(selected.value ? 'stickers.remove_queue' : 'stickers.add_queue'),
);
</script>
<template>
    <Button
        type="button"
        :size="compact ? 'icon-sm' : 'sm'"
        :variant="selected ? 'secondary' : 'outline'"
        :aria-label="label"
        :title="label"
        :aria-pressed="selected"
        :disabled="!selected && queue.count.value >= queueLimit"
        @click="queue.toggle(record)"
    >
        <DynamicIcon :name="selected ? 'check' : 'printer'" />
        <span v-if="!compact" class="hidden sm:inline">{{ label }}</span>
    </Button>
</template>
