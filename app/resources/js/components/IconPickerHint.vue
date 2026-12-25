<script setup lang="ts">
import {
    PopoverRoot,
    PopoverTrigger,
    PopoverPortal,
    PopoverContent,
} from 'reka-ui';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import type { IconPickerCopy } from '@/components/IconPicker.vue';

defineProps<{ labels: IconPickerCopy; disabled?: boolean }>();
const examples = ['tag', 'lucide:house', 'biskit:shield-key'];
</script>

<template>
    <PopoverRoot v-if="labels.hint">
        <PopoverTrigger as-child :disabled="disabled">
            <Button
                type="button"
                variant="ghost"
                size="icon"
                :disabled="disabled"
                :aria-label="labels.help"
                :title="labels.help"
                class="shrink-0 text-muted-foreground hover:text-brand"
            >
                <DynamicIcon name="info" class="size-5" />
            </Button>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent
                side="bottom"
                align="end"
                :side-offset="6"
                :collision-padding="12"
                :aria-label="labels.help"
                class="theme-workspace z-50 max-h-[var(--reka-popover-content-available-height)] w-80 max-w-[var(--reka-popover-content-available-width)] overflow-y-auto rounded-lg border border-border bg-popover p-3 text-popover-foreground shadow-lg outline-none"
            >
                <div
                    class="flex items-start gap-2.5 rounded-lg text-xs leading-relaxed"
                >
                    <DynamicIcon
                        name="info"
                        class="mt-0.5 size-4 shrink-0 text-brand"
                    />
                    <div class="min-w-0 space-y-1.5">
                        <p class="font-semibold text-foreground">
                            {{ labels.default_library }}
                        </p>
                        <p class="text-muted-foreground">{{ labels.hint }}</p>
                        <div class="flex flex-wrap gap-1.5">
                            <code
                                v-for="example in examples"
                                :key="example"
                                class="rounded border border-border/80 bg-card px-1.5 py-0.5 font-mono text-[11px] text-foreground"
                                >{{ example }}</code
                            >
                        </div>
                        <div
                            class="flex flex-wrap items-center gap-x-3 gap-y-1 text-muted-foreground"
                        >
                            <span>{{ labels.sources }}</span>
                            <a
                                href="https://lucide.dev/icons/"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 font-medium text-brand hover:underline"
                                >Lucide
                                <DynamicIcon
                                    name="external-link"
                                    class="size-3"
                            /></a>
                            <a
                                href="https://iconify.design/"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 font-medium text-brand hover:underline"
                                >Iconify
                                <DynamicIcon
                                    name="external-link"
                                    class="size-3"
                            /></a>
                        </div>
                    </div>
                </div>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
