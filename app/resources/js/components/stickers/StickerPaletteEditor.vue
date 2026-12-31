<script setup lang="ts">
import { computed } from 'vue';
import AccentColorField from '@/components/forms/AccentColorField.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import { getModelTheme } from './engine/stickerModelTheme';
import { stickerTypes, stickerIcons, type StickerType } from '@/types/stickers';
import {
    paletteValue,
    resolveStickerPalette,
    type StickerPalette,
    type StickerPaletteOverrides,
} from './stickerPalette';

const props = defineProps<{
    id: string;
    fallback: StickerPalette;
    inherit?: boolean;
    disabled?: boolean;
    errors?: Record<string, string>;
}>();
const colors = defineModel<StickerPaletteOverrides>({ required: true });
const effective = computed(() =>
    resolveStickerPalette(props.fallback, colors.value),
);
const canReset = computed(() =>
    stickerTypes.some((type) => colors.value[type] !== null),
);
function update(type: StickerType, value: string | null) {
    colors.value = { ...colors.value, [type]: value };
}
</script>
<template>
    <div class="@container space-y-3">
        <div
            class="grid gap-4 rounded-xl border bg-card p-3 sm:p-4 @min-[40rem]:grid-cols-2"
        >
            <div
                v-for="type in stickerTypes"
                :key="type"
                class="min-w-0 space-y-2"
            >
                <div
                    class="flex items-center gap-2 rounded-md border bg-white px-2.5 py-1.5 text-sm font-medium"
                    :style="{
                        borderColor: effective[type],
                        color: getModelTheme(type, true, effective).headerText,
                    }"
                >
                    <DynamicIcon
                        :name="stickerIcons[type]"
                        class="size-4 shrink-0"
                    />
                    <span class="truncate">{{
                        __('stickers.entity_' + type)
                    }}</span>
                </div>
                <AccentColorField
                    :id="id + '-' + type"
                    :label="__('stickers.entity_' + type)"
                    :model-value="colors[type]"
                    :fallback="fallback[type]"
                    :inherit="inherit"
                    :disabled="disabled"
                    :error="errors?.[type]"
                    @update:model-value="update(type, $event)"
                />
            </div>
        </div>
        <Button
            type="button"
            variant="outline"
            size="sm"
            :disabled="disabled || !canReset"
            @click="colors = paletteValue()"
            ><DynamicIcon name="rotate-ccw" class="size-4" />{{
                __(
                    inherit
                        ? 'stickers.palette_inherit_all'
                        : 'stickers.palette_reset_all',
                )
            }}</Button
        >
    </div>
</template>
