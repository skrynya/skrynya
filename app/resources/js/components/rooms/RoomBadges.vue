<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import EntityStatusBadge from '@/components/directory/EntityStatusBadge.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { RoomRow } from '@/types/rooms';
const props = withDefaults(
    defineProps<{ room: RoomRow; showCounts?: boolean }>(),
    { showCounts: true },
);
const badges = computed(() =>
    [
        {
            label: 'floor.equipments',
            count: props.room.equipmentsCount,
            icon: 'archive',
        },
        {
            label: 'floor.containers',
            count: props.room.containersCount,
            icon: 'box',
        },
        { label: 'room.items', count: props.room.itemsCount, icon: 'package' },
        {
            label: 'room.vehicles',
            count: props.room.vehiclesCount,
            icon: 'car',
        },
    ].filter(({ count }) => count !== null),
);
</script>
<template>
    <div class="flex flex-wrap gap-1.5">
        <Badge v-if="room.number !== null" variant="outline"
            >#{{ room.number }}</Badge
        >
        <EntityStatusBadge
            :active="room.isActive"
            :label="__('location.' + (room.isActive ? 'active' : 'inactive'))"
        />
        <Badge v-if="room.isDefault" variant="secondary" class="gap-2"
            ><DynamicIcon name="star" class="size-3" />{{
                __('room.default')
            }}</Badge
        >
        <template v-if="showCounts">
            <Badge
                v-for="badge in badges"
                :key="badge.label"
                variant="outline"
                class="gap-2"
            >
                <DynamicIcon :name="badge.icon" class="size-3" />{{
                    __(badge.label)
                }}: {{ badge.count }}
            </Badge>
        </template>
    </div>
</template>
