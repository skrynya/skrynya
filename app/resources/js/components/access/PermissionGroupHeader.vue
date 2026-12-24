<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { CollapsibleTrigger } from '@/components/ui/collapsible';
import PermissionIconBadge from './PermissionIconBadge.vue';

defineProps<{
    icon: string;
    label: string;
    count: number;
    open: boolean;
}>();
</script>

<template>
    <h3 class="font-semibold text-gray-800 dark:text-gray-100">
        <CollapsibleTrigger as-child>
            <button
                type="button"
                class="flex w-full items-center gap-2 bg-gray-50/70 px-3 py-2.5 text-left transition hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-brand-tint focus-visible:outline-none focus-visible:ring-inset dark:bg-gray-700/30 dark:hover:bg-gray-700/60"
                :class="
                    open
                        ? 'border-b border-gray-200 dark:border-gray-700/60'
                        : ''
                "
            >
                <PermissionIconBadge :icon="icon" tone="brand" compact />
                <span
                    class="min-w-0 flex-1 text-[13px] break-words @min-[800px]:text-sm"
                    >{{ label }}</span
                >
                <Badge
                    variant="secondary"
                    class="shrink-0 px-1.5 text-[11px]"
                    >{{ count }}</Badge
                >
                <DynamicIcon
                    name="chevron-down"
                    class="size-4 shrink-0 text-muted-foreground transition-transform"
                    :class="{ 'rotate-180': open }"
                />
            </button>
        </CollapsibleTrigger>
    </h3>
</template>
