<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';

defineProps<{
    title: string;
    icon: string;
    iconClass?: string;
    visible: number;
    total: number;
}>();
</script>

<template>
    <header
        class="flex flex-wrap items-center justify-between gap-3 border-b border-border p-4"
    >
        <div class="flex items-center gap-2">
            <DynamicIcon
                :name="icon"
                class="size-5"
                :class="iconClass ?? 'text-brand'"
            />
            <div>
                <h2 class="text-sm font-bold text-card-foreground">
                    {{ title }}
                </h2>
                <p class="text-xs text-muted-foreground">
                    {{
                        __('background_tasks.shown', { count: visible, total })
                    }}
                </p>
            </div>
            <Badge variant="secondary">{{ total }}</Badge>
        </div>
        <slot />
    </header>
</template>
