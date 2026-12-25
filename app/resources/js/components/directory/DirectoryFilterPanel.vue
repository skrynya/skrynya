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
        class="hidden min-w-0 rounded-xl border border-border bg-card p-4 shadow-xs lg:block"
    >
        <header
            class="flex min-h-10 min-w-0 items-center justify-between gap-2 border-b border-border pb-2"
        >
            <h2 class="flex min-w-0 items-center gap-2 text-sm font-semibold">
                <DynamicIcon
                    name="sliders-horizontal"
                    class="size-4 shrink-0 text-brand"
                />{{ title }}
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
            class="theme-workspace w-full max-w-sm overflow-y-auto p-4"
        >
            <SheetHeader
                ><SheetTitle>{{ title }}</SheetTitle
                ><SheetDescription>{{
                    description
                }}</SheetDescription></SheetHeader
            >
            <Button
                v-if="activeCount"
                type="button"
                variant="outline"
                size="sm"
                class="w-full whitespace-normal"
                @click="$emit('reset')"
            >
                <DynamicIcon name="rotate-ccw" class="size-4" />
                {{ resetLabel }}
            </Button>
            <DirectoryFilterGroups
                :groups="groups"
                :values="values"
                @change="(key, value) => $emit('change', key, value)"
            />
        </SheetContent>
    </Sheet>
</template>
