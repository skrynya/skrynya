<script setup lang="ts">
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { StickerIdentity } from '@/types/stickers';
import EntityQrDialog from './EntityQrDialog.vue';

defineProps<{
    organizationId: number;
    record: StickerIdentity;
    compact?: boolean;
}>();
const open = ref(false);
</script>
<template>
    <Button
        type="button"
        variant="outline"
        :size="compact ? 'icon-sm' : 'sm'"
        :title="__('stickers.qr')"
        :aria-label="__('stickers.qr')"
        @click="open = true"
    >
        <DynamicIcon name="qr-code" />
        <span v-if="!compact" class="hidden sm:inline">{{
            __('stickers.qr')
        }}</span>
    </Button>
    <EntityQrDialog
        v-model:open="open"
        :organization-id="organizationId"
        :record="record"
    />
</template>
