<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetDescription,
    SheetTrigger,
} from '@/components/ui/sheet';
import DirectoryFilterGroups from './DirectoryFilterGroups.vue';
import type { FilterValue } from '@/types/directory-filters';
import type { DirectoryFilterConfig } from '@/types/entity-pages';

defineProps<DirectoryFilterConfig & { triggerOnly?: boolean }>();
defineEmits<{ change: [key: string, value: FilterValue]; reset: [] }>();
</script>
<template>
    <aside
        v-if="!triggerOnly"
        class="hidden min-w-0 rounded-xl border border-border/60 bg-card px-5 pt-4 pb-1 shadow-xs lg:block"
    >
        <header
            class="flex min-h-9 min-w-0 items-center justify-between gap-2 border-b border-border/60 pb-2"
        >
            <h2
                class="min-w-0 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
            >
                {{ title }}
            </h2>
            <Button
                v-if="activeCount"
                type="button"
                size="icon-sm"
                variant="ghost"
                :aria-label="resetLabel"
                :title="resetLabel"
                @click="$emit('reset')"
            >
                <DynamicIcon name="rotate-ccw" class="size-4" />
            </Button>
        </header>
        <DirectoryFilterGroups
            :empty-label="emptyLabel"
            :groups="groups"
            :values="values"
            @change="(key, value) => $emit('change', key, value)"
        />
    </aside>
    <Sheet v-else>
        <SheetTrigger as-child>
            <Button
                type="button"
                variant="outline"
                size="icon"
                class="relative lg:hidden"
                :title="title"
                :aria-label="activeCount ? title + ': ' + activeCount : title"
            >
                <DynamicIcon name="sliders-horizontal" class="size-4" />
                <Badge
                    v-if="activeCount"
                    class="absolute -top-1.5 -right-1.5 min-w-4 justify-center px-1 py-0 text-[10px] tabular-nums"
                    >{{ activeCount }}</Badge
                >
            </Button>
        </SheetTrigger>
        <SheetContent
            side="left"
            close-icon="arrow-left"
            close-class="top-2 right-3 flex size-9 items-center justify-center rounded-lg text-muted-foreground data-[state=open]:bg-transparent hover:bg-muted"
            class="theme-workspace w-full max-w-sm gap-0 overflow-hidden bg-card"
        >
            <SheetHeader
                class="flex-row items-center justify-between gap-2 border-b border-border/60 py-3 pr-14 pl-4"
            >
                <SheetTitle
                    class="flex min-w-0 items-center gap-2 text-sm font-semibold tracking-wider uppercase"
                >
                    <span class="truncate">{{ title }}</span>
                    <Badge
                        v-if="activeCount"
                        variant="secondary"
                        class="text-xs tabular-nums"
                        >{{ activeCount }}</Badge
                    >
                </SheetTitle>
                <SheetDescription class="sr-only">{{
                    description
                }}</SheetDescription>
                <Button
                    v-if="activeCount"
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="resetLabel"
                    :title="resetLabel"
                    @click="$emit('reset')"
                >
                    <DynamicIcon name="rotate-ccw" class="size-4" />
                </Button>
            </SheetHeader>
            <div class="min-h-0 flex-1 overflow-y-auto px-4 pb-4">
                <DirectoryFilterGroups
                    :empty-label="emptyLabel"
                    :groups="groups"
                    :values="values"
                    @change="(key, value) => $emit('change', key, value)"
                />
            </div>
        </SheetContent>
    </Sheet>
</template>
