<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import { stickerTypes } from '@/types/stickers';

const entityType = defineModel<string | null>('entityType', { required: true });
const printerType = defineModel<string | null>('printerType', {
    required: true,
});
defineEmits<{ change: [] }>();
</script>
<template>
    <div class="flex flex-wrap gap-2">
        <select
            v-model="entityType"
            :aria-label="__('stickers.entity_types')"
            class="max-w-full rounded-lg border bg-card px-3 py-2 text-sm"
            @change="$emit('change')"
        >
            <option :value="null">{{ __('stickers.all') }}</option>
            <option v-for="type in stickerTypes" :key="type" :value="type">
                {{ __('stickers.entity_' + type) }}
            </option>
        </select>
        <select
            v-model="printerType"
            :aria-label="__('stickers.printer_type')"
            class="rounded-lg border bg-card px-3 py-2 text-sm"
            @change="$emit('change')"
        >
            <option :value="null">{{ __('stickers.all') }}</option>
            <option
                v-for="type in ['standard', 'thermal']"
                :key="type"
                :value="type"
            >
                {{ __('stickers.' + type) }}
            </option>
        </select>
    </div>
</template>
