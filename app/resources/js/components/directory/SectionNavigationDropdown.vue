<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { SectionNavigationOption } from '@/types/ui';

type Entry = SectionNavigationOption & { href?: string };

const props = defineProps<{
    entries: Entry[];
    active: string | null;
    label: string;
    preserveScroll?: boolean;
    disabled?: boolean;
    countVariant?: 'secondary' | 'error';
}>();
const emit = defineEmits<{ navigate: []; select: [key: string] }>();
function select(entry: Entry) {
    if (props.disabled) return;
    if (entry.href) emit('navigate');
    else emit('select', entry.key);
}
const current = computed(() =>
    props.entries.find(({ key }) => key === props.active),
);
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child :disabled="disabled">
            <Button
                type="button"
                :disabled="disabled"
                variant="outline"
                size="auto"
                class="min-h-11 w-full justify-start rounded-lg bg-card px-3 py-2.5 text-left text-card-foreground"
                :aria-label="
                    current
                        ? label +
                          ': ' +
                          current.label +
                          (current.requiredHint
                              ? ' — ' + current.requiredHint
                              : '')
                        : label
                "
            >
                <span
                    class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-brand-tint/15 text-brand"
                >
                    <DynamicIcon
                        :name="current?.icon ?? 'list'"
                        class="size-4"
                    />
                </span>
                <span class="flex min-w-0 flex-1 items-baseline gap-1">
                    <span class="min-w-0 truncate">{{
                        current?.label ?? label
                    }}</span>
                    <span
                        v-if="current?.requiredHint"
                        class="shrink-0 font-semibold text-error-text"
                        :title="current.requiredHint"
                        aria-hidden="true"
                        >*</span
                    >
                </span>
                <Badge
                    v-if="current?.count != null"
                    :variant="countVariant ?? 'secondary'"
                    class="shrink-0 tabular-nums"
                    :class="
                        countVariant !== 'error'
                            ? 'bg-brand-tint/20 text-brand'
                            : ''
                    "
                    >{{ current.count }}</Badge
                >
                <DynamicIcon
                    name="chevron-down"
                    class="size-4 text-muted-foreground"
                />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            align="start"
            class="theme-workspace w-[var(--reka-dropdown-menu-trigger-width)] max-w-[calc(100vw-2rem)] rounded-lg p-1 shadow-lg"
        >
            <DropdownMenuItem
                v-for="entry in entries"
                :key="entry.key"
                as-child
                class="min-h-11 cursor-pointer gap-2 rounded-md px-2 py-2 font-medium"
                :class="
                    entry.key === active ? 'bg-brand-tint/10 text-brand' : ''
                "
            >
                <component
                    :is="entry.href ? Link : 'button'"
                    v-bind="
                        entry.href
                            ? { href: entry.href, preserveScroll }
                            : { type: 'button' }
                    "
                    :aria-current="
                        entry.key === active
                            ? entry.href
                                ? 'page'
                                : 'true'
                            : undefined
                    "
                    class="w-full text-left"
                    @click="select(entry)"
                >
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-brand-tint/10 text-brand"
                    >
                        <DynamicIcon :name="entry.icon" class="size-4" />
                    </span>
                    <span class="flex min-w-0 flex-1 items-baseline gap-1">
                        <span class="min-w-0 break-words">{{
                            entry.label
                        }}</span>
                        <span
                            v-if="entry.requiredHint"
                            class="shrink-0 font-semibold text-error-text"
                            :title="entry.requiredHint"
                            aria-hidden="true"
                            >*</span
                        >
                        <span v-if="entry.requiredHint" class="sr-only">{{
                            entry.requiredHint
                        }}</span>
                    </span>
                    <Badge
                        v-if="entry.count != null"
                        :variant="countVariant ?? 'secondary'"
                        class="shrink-0 tabular-nums"
                        >{{ entry.count }}</Badge
                    >
                    <DynamicIcon
                        v-if="entry.key === active"
                        name="check"
                        class="size-4 shrink-0 text-brand"
                    />
                    <span v-else class="size-4 shrink-0" aria-hidden="true" />
                </component>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
