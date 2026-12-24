<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { IconPickerCopy } from '@/components/IconPicker.vue';

defineProps<{ labels: IconPickerCopy }>();
const examples = ['tag', 'lucide:house', 'biskit:shield-key'];
</script>

<template>
    <div
        v-if="labels.hint"
        class="flex items-start gap-2.5 rounded-lg border border-brand/15 bg-brand/5 px-3 py-2.5 text-xs leading-relaxed"
    >
        <DynamicIcon name="info" class="mt-0.5 size-4 shrink-0 text-brand" />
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
                    >Lucide <DynamicIcon name="external-link" class="size-3"
                /></a>
                <a
                    href="https://iconify.design/"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 font-medium text-brand hover:underline"
                    >Iconify <DynamicIcon name="external-link" class="size-3"
                /></a>
            </div>
        </div>
    </div>
</template>
