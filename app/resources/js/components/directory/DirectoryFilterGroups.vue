<script setup lang="ts">
import {
    hasActiveFilter,
    useDirectoryFilterDisclosure,
} from './useDirectoryFilterDisclosure';
import {
    filterOptionKey,
    isFilterOptionPressed,
} from './directoryFilterOptions';
import DynamicIcon from '@/components/DynamicIcon.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import { validAccentColor } from '@/composables/useWorkspaceAccent';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import type {
    DirectoryFilterGroup,
    DirectoryFilterOption,
    FilterValue,
} from '@/types/directory-filters';

const props = defineProps<{
    groups: DirectoryFilterGroup[];
    values: Record<string, FilterValue>;
    emptyLabel?: string;
}>();
const emit = defineEmits<{ change: [key: string, value: FilterValue] }>();
const { opened, toggle } = useDirectoryFilterDisclosure(
    () => props.groups,
    () => props.values,
);

function isSwatch(option: DirectoryFilterOption) {
    return (
        !option.image &&
        !option.flag &&
        validAccentColor(option.color) &&
        (option.colorMode ?? 'swatch') === 'swatch'
    );
}

function pressed(group: DirectoryFilterGroup, option: DirectoryFilterOption) {
    return isFilterOptionPressed(group, option, props.values);
}

function select(group: DirectoryFilterGroup, option: DirectoryFilterOption) {
    emit(
        'change',
        filterOptionKey(group, option),
        group.kind === 'choice' ? option.value : !pressed(group, option),
    );
}
</script>
<template>
    <div
        v-if="!groups.length && emptyLabel"
        class="flex min-h-12 items-center gap-2 py-2 text-xs text-muted-foreground"
    >
        <DynamicIcon
            name="filter-x"
            class="size-4 shrink-0 text-muted-foreground/70"
        />
        <span>{{ emptyLabel }}</span>
    </div>
    <div v-else class="divide-y divide-border/60">
        <Collapsible
            v-for="group in groups"
            :key="group.key"
            :open="opened[group.key] ?? false"
            @update:open="toggle(group.key, $event)"
            v-slot="{ open }"
        >
            <CollapsibleTrigger as-child>
                <Button
                    type="button"
                    variant="ghost"
                    size="auto"
                    class="group min-h-14 w-full min-w-0 justify-start gap-2.5 rounded-none px-0 py-3 text-sm font-semibold text-card-foreground hover:bg-transparent hover:text-brand"
                >
                    <DynamicIcon
                        :name="group.icon"
                        class="size-4 shrink-0 text-brand-tint dark:text-brand"
                    />
                    <span
                        class="min-w-0 flex-1 text-left leading-snug break-words whitespace-normal"
                        >{{ group.label }}</span
                    >
                    <span
                        v-if="hasActiveFilter(group, values)"
                        class="size-2 shrink-0 rounded-full bg-brand-tint"
                        aria-hidden="true"
                    />
                    <DynamicIcon
                        name="chevron-down"
                        class="size-4 shrink-0 text-muted-foreground/70 transition-transform group-hover:text-brand"
                        :class="open && 'rotate-180'"
                    />
                </Button>
            </CollapsibleTrigger>
            <CollapsibleContent class="space-y-1 pb-3">
                <Button
                    v-for="option in group.options"
                    :key="
                        group.kind === 'choice'
                            ? String(option.value)
                            : option.key
                    "
                    type="button"
                    variant="ghost"
                    size="auto"
                    :aria-pressed="pressed(group, option)"
                    class="w-full min-w-0 justify-start gap-2 rounded-lg px-2 py-2 text-sm text-muted-foreground hover:bg-muted/60 hover:text-foreground aria-pressed:bg-brand-tint/15 aria-pressed:text-brand aria-pressed:hover:bg-brand-tint/20"
                    @click="select(group, option)"
                >
                    <span
                        v-if="isSwatch(option)"
                        class="flex size-7 shrink-0 items-center justify-center rounded-md bg-brand-tint/10 text-brand"
                    >
                        <span
                            class="size-4 rounded-full border border-border"
                            :style="{ backgroundColor: option.color }"
                        />
                    </span>
                    <WorkspaceAvatar
                        v-else
                        :image="option.image"
                        :flag="option.flag"
                        :icon="option.icon"
                        :color="option.color"
                        :foreground-color="option.foregroundColor"
                        :color-mode="
                            option.colorMode === 'icon' ? 'icon' : 'fill'
                        "
                        fallback="circle-help"
                        size="filter"
                    />
                    <span
                        class="min-w-0 flex-1 text-left break-words whitespace-normal"
                        >{{ option.label }}</span
                    >
                    <Badge
                        v-if="option.count !== null"
                        variant="secondary"
                        class="shrink-0 tabular-nums"
                        :class="
                            pressed(group, option)
                                ? 'bg-brand-tint/20 text-brand'
                                : ''
                        "
                        >{{ option.count }}</Badge
                    >
                </Button>
            </CollapsibleContent>
        </Collapsible>
    </div>
</template>
