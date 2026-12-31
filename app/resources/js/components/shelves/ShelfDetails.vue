<script setup lang="ts">
import EquipmentLayoutPanel from '@/components/equipment/EquipmentLayoutPanel.vue';
import ShelfInformation from './ShelfInformation.vue';
import ShelfItemsPanel from './ShelfItemsPanel.vue';
import ShelfContainersPanel from './ShelfContainersPanel.vue';
import type { ShelfDetailProps, ShelfRoute } from '@/types/shelves';

defineProps<ShelfDetailProps & { active: string | null; target: ShelfRoute }>();
</script>
<template>
    <ShelfInformation
        v-if="active === 'information'"
        :shelf="shelf"
        :equipment="equipment"
    />
    <ShelfItemsPanel
        v-else-if="active === 'contents' && contents"
        :key="shelf.id"
        :target="target"
        :shelf-name="shelf.name"
        :contents="contents"
        :can-manage="canManageContents"
    />
    <ShelfContainersPanel
        v-else-if="active === 'containers' && containers"
        :key="shelf.id"
        :target="target"
        :shelf-name="shelf.name"
        :containers="containers"
        :can-manage="canManageContainers"
    />
    <EquipmentLayoutPanel
        v-else-if="active === 'layout' && scene"
        :key="shelf.id"
        :context="{ organization, canEditLayout }"
        :equipment="equipment"
        :scene="scene"
        :fixed-shelf-id="shelf.id"
    />
</template>
