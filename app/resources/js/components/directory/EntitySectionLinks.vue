<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { NavigationEntry } from '@/types/ui';
import SectionNavigationDropdown from './SectionNavigationDropdown.vue';

defineProps<{
    entries: NavigationEntry[];
    active: string | null;
    label: string;
}>();
defineEmits<{ navigate: [] }>();
</script>

<template>
    <nav :aria-label="label" class="w-full min-w-0 @min-[48rem]:w-auto">
        <div v-if="entries.length" class="mb-2 @min-[48rem]:hidden">
            <SectionNavigationDropdown
                :entries="entries"
                :active="active"
                :label="label"
                preserve-scroll
                @navigate="$emit('navigate')"
            />
        </div>
        <div
            class="hidden min-w-0 flex-wrap items-center gap-x-2 gap-y-1 @min-[48rem]:flex"
        >
            <Button
                v-for="entry in entries"
                :key="entry.key"
                as-child
                variant="ghost"
                size="auto"
                class="min-h-11 min-w-0 justify-start gap-2 rounded-t-lg rounded-b-none border-b-2 border-transparent px-3 py-3 text-sm text-muted-foreground hover:bg-muted/60 hover:text-foreground aria-[current=page]:border-brand aria-[current=page]:bg-brand-tint/10 aria-[current=page]:text-brand"
            >
                <Link
                    :href="entry.href"
                    :aria-current="entry.key === active ? 'page' : undefined"
                    preserve-scroll
                    @click="$emit('navigate')"
                >
                    <span
                        class="flex size-5 shrink-0 items-center justify-center text-current"
                    >
                        <DynamicIcon :name="entry.icon" class="size-4" />
                    </span>
                    <span
                        class="min-w-0 text-left break-words whitespace-normal"
                        >{{ entry.label }}</span
                    >
                    <Badge
                        v-if="entry.count != null"
                        variant="secondary"
                        class="shrink-0 tabular-nums"
                        :class="
                            entry.key === active
                                ? 'bg-brand-tint/20 text-brand'
                                : ''
                        "
                        >{{ entry.count }}</Badge
                    >
                </Link>
            </Button>
        </div>
    </nav>
</template>
