<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import {
    readableThemeText,
    readableFilledText,
    filledForeground,
} from '@/composables/useWorkspaceTheme';
import { validAccentColor } from '@/composables/useWorkspaceAccent';
import {
    effectivePalette,
    filledThemeColors,
    type ThemePalette,
    type PaletteMode,
} from '@/types/theme';
const props = defineProps<{
    palette: ThemePalette;
    fallback: ThemePalette;
    mode: PaletteMode;
}>();
const colors = computed(() => effectivePalette(props.palette, props.fallback));
const statuses = filledThemeColors.filter((key) => key !== 'accent');
const icons = {
    success: 'circle-check',
    error: 'circle-x',
    destructive: 'trash-2',
    warning: 'triangle-alert',
    info: 'info',
} as const;
function style(color: string | null) {
    return validAccentColor(color)
        ? {
              backgroundColor: color,
              color: filledForeground(color, colors.value.on_fill),
          }
        : undefined;
}
</script>
<template>
    <div
        class="space-y-3 rounded-xl border border-border p-4"
        :style="{
            backgroundColor:
                colors.surface ?? (mode === 'light' ? '#ffffff' : '#1f2937'),
            color: colors.text ?? undefined,
        }"
    >
        <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-semibold">{{
                __('appearance.theme_preview')
            }}</span>
            <span
                class="rounded-md px-3 py-1.5 text-sm font-medium"
                :style="style(colors.accent)"
                >{{ __('appearance.theme_colors.accent') }}</span
            >
        </div>
        <p class="text-sm">{{ __('appearance.theme_preview_text') }}</p>
        <div class="flex flex-wrap gap-2">
            <span
                v-for="role in statuses"
                :key="role"
                class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium"
                :style="style(colors[role])"
            >
                <DynamicIcon :name="icons[role]" class="size-3.5" />{{
                    __('appearance.theme_colors.' + role)
                }}
            </span>
        </div>
    </div>
    <p
        v-if="!readableThemeText(colors.text, mode, colors.surface)"
        class="flex items-center gap-2 text-xs text-warning-text"
        role="status"
    >
        <DynamicIcon name="triangle-alert" class="size-4 shrink-0" />{{
            __('appearance.theme_text_contrast_warning')
        }}
    </p>
    <p
        v-if="!readableFilledText(colors)"
        class="flex items-center gap-2 text-xs text-warning-text"
        role="status"
    >
        <DynamicIcon name="triangle-alert" class="size-4 shrink-0" />{{
            __('appearance.theme_fill_contrast_warning')
        }}
    </p>
</template>
