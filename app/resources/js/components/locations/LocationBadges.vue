<script setup lang="ts">
import { ROOM_ICON } from '@/components/rooms/roomIcon';
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import EntityStatusBadge from '@/components/directory/EntityStatusBadge.vue';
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
            icon: ROOM_ICON,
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
        <EntityStatusBadge
            :active="location.isActive"
            :label="
                __('location.' + (location.isActive ? 'active' : 'inactive'))
            "
        />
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
