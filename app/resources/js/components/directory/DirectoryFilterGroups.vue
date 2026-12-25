<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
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
}>();
const emit = defineEmits<{ change: [key: string, value: FilterValue] }>();

function optionKey(group: DirectoryFilterGroup, option: DirectoryFilterOption) {
    return group.kind === 'choice' ? group.key : option.key!;
}

function pressed(group: DirectoryFilterGroup, option: DirectoryFilterOption) {
    const value = props.values[optionKey(group, option)];
    return group.kind === 'choice'
        ? (value ?? null) === option.value
        : value === true;
}

function select(group: DirectoryFilterGroup, option: DirectoryFilterOption) {
    emit(
        'change',
        optionKey(group, option),
        group.kind === 'choice' ? option.value : !pressed(group, option),
    );
}
</script>
<template>
    <div class="divide-y divide-border">
        <Collapsible
            v-for="group in groups"
            :key="group.key"
            default-open
            class="py-3"
            v-slot="{ open }"
        >
            <CollapsibleTrigger as-child>
                <Button
                    type="button"
                    variant="ghost"
                    size="auto"
                    class="w-full min-w-0 justify-start gap-2 px-1 py-2 text-xs font-semibold uppercase"
                >
                    <DynamicIcon
                        :name="group.icon"
                        class="size-4 shrink-0 text-muted-foreground"
                    />
                    <span
                        class="min-w-0 flex-1 text-left leading-tight break-words whitespace-normal"
                        >{{ group.label }}</span
                    >
                    <DynamicIcon
                        name="chevron-down"
                        class="size-3 shrink-0 transition-transform"
                        :class="open && 'rotate-180'"
                    />
                </Button>
            </CollapsibleTrigger>
            <CollapsibleContent class="space-y-1">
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
                        class="flex size-7 shrink-0 items-center justify-center rounded-md bg-brand-tint/10 text-brand"
                    >
                        <DynamicIcon :name="option.icon" class="size-4" />
                    </span>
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
