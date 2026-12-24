<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DirectoryLayout from '@/components/directory/DirectoryLayout.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';

export type DirectoryTab = {
    key: string;
    label: string;
    icon: string;
    href: string;
    count?: number | null;
};

defineProps<{
    title: string;
    description?: string;
    navigationLabel: string;
    tabs: DirectoryTab[];
    active: string;
}>();
</script>

<template>
    <DirectoryLayout :title="title" :description="description">
        <div class="overflow-hidden rounded-xl bg-card shadow-sm">
            <div class="flex min-w-0 flex-col md:flex-row">
                <aside
                    class="shrink-0 border-b border-border bg-muted/30 md:w-64 md:border-r md:border-b-0 md:bg-transparent"
                >
                    <nav
                        class="flex items-center gap-1.5 overflow-x-auto p-3 md:flex-col md:items-stretch md:p-4"
                        :aria-label="navigationLabel"
                    >
                        <Link
                            v-for="tab in tabs"
                            :key="tab.key"
                            :href="tab.href"
                            :aria-current="
                                active === tab.key ? 'page' : undefined
                            "
                            class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition"
                            :class="
                                active === tab.key
                                    ? 'bg-brand-tint/10 font-semibold text-brand dark:bg-brand-tint/20'
                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                            "
                        >
                            <DynamicIcon
                                :name="tab.icon"
                                class="size-4 shrink-0"
                            />
                            <span
                                class="min-w-0 flex-1 max-md:whitespace-nowrap"
                                >{{ tab.label }}</span
                            >
                            <Badge
                                v-if="
                                    tab.count !== undefined &&
                                    tab.count !== null
                                "
                                variant="secondary"
                                class="ml-auto shrink-0 rounded-full px-2 text-xs tabular-nums"
                                >{{ tab.count }}</Badge
                            >
                        </Link>
                    </nav>
                </aside>
                <div class="min-w-0 grow p-4 sm:p-6 md:p-8">
                    <slot />
                </div>
            </div>
        </div>
    </DirectoryLayout>
</template>
