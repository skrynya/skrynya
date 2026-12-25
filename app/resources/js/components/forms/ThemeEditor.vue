<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { __ } from '@/composables/useTranslation';
import AccentColorField from './AccentColorField.vue';
import ThemePreview from './ThemePreview.vue';
import SectionNavigationDropdown from '@/components/directory/SectionNavigationDropdown.vue';
import { Button } from '@/components/ui/button';
import {
    accentForeground,
    validAccentColor,
} from '@/composables/useWorkspaceAccent';
import DynamicIcon from '@/components/DynamicIcon.vue';
import {
    themeValue,
    themeModes,
    themeColors,
    type ThemeValue,
    type PaletteMode,
    type ThemeColor,
} from '@/types/theme';

const paletteGroups: { key: string; icon: string; colors: ThemeColor[] }[] = [
    {
        key: 'base',
        icon: 'palette',
        colors: ['accent', 'text', 'surface', 'on_fill'],
    },
    {
        key: 'states',
        icon: 'circle-check',
        colors: ['success', 'error', 'destructive', 'warning', 'info'],
    },
];

const props = defineProps<{
    id: string;
    fallback: ThemeValue;
    inherit?: boolean;
    disabled?: boolean;
    errors?: Record<string, string>;
}>();
const theme = defineModel<ThemeValue>({ required: true });
const mode = ref<PaletteMode>('light');
const sections = computed(() =>
    themeModes.map((key) => ({
        key,
        label: __('appearance.' + key),
        icon: key === 'light' ? 'sun' : 'moon',
        count:
            Object.keys(props.errors ?? {}).filter((error) =>
                error.startsWith(key + '.'),
            ).length || null,
    })),
);
watch(
    () => props.errors,
    (errors) => {
        const first = Object.keys(errors ?? {}).find(
            (key) => key.startsWith('light.') || key.startsWith('dark.'),
        );
        if (first) mode.value = first.startsWith('dark.') ? 'dark' : 'light';
    },
    { deep: true, immediate: true },
);
function select(value: string) {
    if (value === 'light' || value === 'dark') mode.value = value;
}
function update(key: ThemeColor, value: string | null) {
    theme.value = {
        ...theme.value,
        [mode.value]: { ...theme.value[mode.value], [key]: value },
    };
}
function resetPalette() {
    theme.value = { ...theme.value, [mode.value]: themeValue()[mode.value] };
}
const automaticSample = computed(() => {
    const color =
        theme.value[mode.value].accent ?? props.fallback[mode.value].accent;
    return validAccentColor(color) ? accentForeground(color) : '#ffffff';
});
const canReset = computed(() =>
    themeColors.some((key) => theme.value[mode.value][key] !== null),
);
</script>
<template>
    <div class="@container space-y-4">
        <SectionNavigationDropdown
            :entries="sections"
            :active="mode"
            :label="__('appearance.theme_palette')"
            :disabled="disabled"
            count-variant="error"
            @select="select"
        />
        <section
            v-for="group in paletteGroups"
            :key="group.key"
            class="min-w-0 rounded-xl border border-border/80 bg-card"
            :aria-labelledby="id + '-' + group.key"
        >
            <header
                class="flex items-center gap-2.5 border-b border-border/80 px-3 py-2.5 sm:px-4"
            >
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-tint/10 text-brand"
                >
                    <DynamicIcon :name="group.icon" class="size-4" />
                </span>
                <h3
                    :id="id + '-' + group.key"
                    class="text-sm font-semibold text-card-foreground"
                >
                    {{ __('appearance.theme_group_' + group.key) }}
                </h3>
            </header>
            <div
                class="grid gap-x-4 gap-y-4 p-3 sm:p-4 @min-[40rem]:grid-cols-2"
            >
                <AccentColorField
                    v-for="key in group.colors"
                    :key="mode + '-' + key"
                    :id="id + '-' + mode + '-' + key"
                    :label="__('appearance.theme_colors.' + key)"
                    :model-value="theme[mode][key]"
                    :fallback="fallback[mode][key]"
                    :inherit="inherit"
                    :automatic="key === 'on_fill'"
                    :automatic-sample="
                        key === 'on_fill' ? automaticSample : undefined
                    "
                    :disabled="disabled"
                    :error="errors?.[mode + '.' + key]"
                    @update:model-value="update(key, $event)"
                />
            </div>
        </section>
        <Button
            type="button"
            variant="outline"
            size="sm"
            :disabled="disabled || !canReset"
            @click="resetPalette"
        >
            <DynamicIcon name="rotate-ccw" class="size-4" />{{
                __(
                    inherit
                        ? 'appearance.theme_inherit_palette'
                        : 'appearance.theme_reset_palette',
                )
            }}
        </Button>
        <ThemePreview
            :mode="mode"
            :palette="theme[mode]"
            :fallback="fallback[mode]"
        />
    </div>
</template>
