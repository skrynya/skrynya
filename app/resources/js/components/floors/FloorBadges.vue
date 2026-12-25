<script setup lang="ts">
import { ROOM_ICON } from '@/components/rooms/roomIcon';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { FloorRow } from '@/types/floors';
const props = defineProps<{ floor: FloorRow }>();
const badges = computed(() =>
    [
        { key: 'rooms', count: props.floor.roomsCount, icon: ROOM_ICON },
        {
            key: 'equipments',
            count: props.floor.equipmentsCount,
            icon: 'archive',
        },
        { key: 'containers', count: props.floor.containersCount, icon: 'box' },
    ].filter(({ count }) => count !== null),
);
</script>
<template>
    <div class="flex flex-wrap gap-1.5">
        <Badge
            v-for="badge in badges"
            :key="badge.key"
            variant="outline"
            class="gap-2"
        >
            <DynamicIcon :name="badge.icon" class="size-3" />
            {{ __('floor.' + badge.key) }}: {{ badge.count }}
        </Badge>
    </div>
</template>
