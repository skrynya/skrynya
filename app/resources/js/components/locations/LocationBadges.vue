<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import type { LocationRow } from '@/types/locations';

const props = withDefaults(
    defineProps<{
        location: Pick<
            LocationRow,
            'code' | 'type' | 'isActive' | 'floorsCount' | 'roomsCount'
        >;
        showCounts?: boolean;
        hideCodeOnNarrow?: boolean;
    }>(),
    { showCounts: true },
);
const counts = computed(() =>
    [
        {
            icon: 'layers',
            label: __('location.floors'),
            value: props.location.floorsCount,
        },
        {
            icon: 'house',
            label: __('location.rooms'),
            value: props.location.roomsCount,
        },
    ].filter(({ value }) => value !== null),
);
</script>
<template>
    <div class="flex flex-wrap items-center gap-1.5">
        <Badge
            variant="outline"
            class="gap-2 font-mono"
            :class="hideCodeOnNarrow ? 'hidden @min-[36rem]:inline-flex' : ''"
            ><DynamicIcon name="hash" class="size-3" />{{
                location.code
            }}</Badge
        >
        <Badge variant="secondary" class="gap-2"
            ><DynamicIcon
                :name="location.type === 'internal' ? 'house' : 'globe'"
                class="size-3"
            />{{ __('location.' + location.type) }}</Badge
        >
        <Badge
            :variant="location.isActive ? 'secondary' : 'outline'"
            :class="
                location.isActive
                    ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                    : 'text-muted-foreground'
            "
            >{{
                __('location.' + (location.isActive ? 'active' : 'inactive'))
            }}</Badge
        >
        <Badge
            v-for="count in showCounts ? counts : []"
            :key="count.icon"
            variant="outline"
            class="gap-2 tabular-nums"
        >
            <DynamicIcon :name="count.icon" class="size-3" />{{ count.label }}:
            {{ count.value }}
        </Badge>
    </div>
</template>
