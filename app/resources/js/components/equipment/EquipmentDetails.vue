<script setup lang="ts">
import EquipmentInformation from './EquipmentInformation.vue';
import EquipmentStructurePanel from './EquipmentStructurePanel.vue';
import EquipmentLayoutPanel from './EquipmentLayoutPanel.vue';
import type { EquipmentDetailProps } from '@/types/equipment';

const props = defineProps<EquipmentDetailProps & { active: string | null }>();
</script>
<template>
    <EquipmentInformation
        v-if="active === 'information'"
        :equipment="equipment"
        :parent-label="parentLabel"
        :order-type="orderType"
    />
    <EquipmentStructurePanel
        v-else-if="active === 'structure' && canViewShelves && scene"
        :context="props"
        :equipment="equipment"
        :scene="scene"
    />
    <EquipmentLayoutPanel
        v-else-if="active === 'layout' && scene"
        :context="props"
        :equipment="equipment"
        :scene="scene"
        :initial-focus="activeSurface"
    />
</template>
