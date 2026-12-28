<script setup lang="ts">
import { computed } from 'vue';
import {
    PopoverRoot,
    PopoverTrigger,
    PopoverPortal,
    PopoverContent,
} from 'reka-ui';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import ColorField from './ColorField.vue';
import { __ } from '@/composables/useTranslation';
import { accentForeground } from '@/composables/useWorkspaceAccent';

const props = defineProps<{
    id: string;
    label: string;
    disabled?: boolean;
    small?: boolean;
    foreground?: boolean;
    error?: string;
}>();
const color = defineModel<string | null>({ required: true });
const swatch = computed(() =>
    /^#[0-9a-fA-F]{6}$/.test(color.value ?? '') ? color.value : null,
);
</script>

<template>
    <PopoverRoot>
        <PopoverTrigger as-child :disabled="disabled">
            <Button
                type="button"
                variant="outline"
                :size="small ? 'icon-sm' : 'icon'"
                :title="label"
                :aria-label="label"
                :aria-invalid="!!error"
                :disabled="disabled"
            >
                <DynamicIcon
                    v-if="foreground"
                    name="type"
                    class="size-4 rounded-sm"
                    :class="!swatch && 'text-muted-foreground'"
                    :style="
                        swatch
                            ? {
                                  color: swatch,
                                  backgroundColor: accentForeground(swatch),
                              }
                            : undefined
                    "
                />
                <span
                    v-else-if="swatch"
                    :style="{ backgroundColor: swatch }"
                    class="size-4 rounded-full border border-black/15 ring-1 ring-border"
                />
                <DynamicIcon
                    v-else
                    name="palette"
                    class="size-4 text-muted-foreground"
                />
            </Button>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent
                align="start"
                :side-offset="6"
                :collision-padding="12"
                class="theme-workspace z-50 w-64 max-w-[var(--reka-popover-content-available-width)] space-y-3 rounded-lg border border-border bg-popover p-3 text-popover-foreground shadow-lg outline-none"
            >
                <ColorField
                    :id="props.id"
                    :label="label"
                    :model-value="color ?? ''"
                    :disabled="disabled"
                    :error="error"
                    @update:model-value="color = $event || null"
                />
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="w-full"
                    :disabled="disabled || !color"
                    @click="color = null"
                >
                    <DynamicIcon name="ban" class="size-4" />
                    {{
                        __(
                            foreground
                                ? 'custom_attribute.option_foreground_auto'
                                : 'custom_attribute.clear',
                        )
                    }}
                </Button>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
