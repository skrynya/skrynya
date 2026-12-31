<script setup lang="ts">
import StickerSettingsFields from './StickerSettingsFields.vue';
import { __ } from '@/composables/useTranslation';
import type { PrintTemplate } from './engine/types';
import type { PrintSettings } from './stickerSettings';

defineProps<{
    hasTemplates: boolean;
    templateId: number | null;
    compatibleTemplates: PrintTemplate[];
}>();
const settings = defineModel<PrintSettings>({ required: true });
defineEmits<{ 'choose-template': [id: number | null] }>();
</script>
<template>
    <section class="space-y-4 rounded-xl border bg-card p-4">
        <h2 class="font-semibold">{{ __('stickers.settings') }}</h2>
        <label v-if="hasTemplates" class="block space-y-1 text-sm"
            ><span class="font-medium">{{ __('stickers.template') }}</span
            ><select
                :value="templateId ?? ''"
                class="w-full rounded-lg border bg-card px-3 py-2"
                @change="
                    $emit(
                        'choose-template',
                        Number(($event.target as HTMLSelectElement).value) ||
                            null,
                    )
                "
            >
                <option value="">
                    {{ __('stickers.manual') }}
                </option>
                <option
                    v-for="template in compatibleTemplates"
                    :key="template.id"
                    :value="template.id"
                >
                    {{ template.name }}
                </option>
            </select></label
        >
        <StickerSettingsFields
            v-model="settings"
            job
            :manual="templateId === null"
        />
    </section>
</template>
