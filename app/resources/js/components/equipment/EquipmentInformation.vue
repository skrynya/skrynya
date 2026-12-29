<script setup lang="ts">
import { computed } from 'vue';
import EntityInformationGrid from '@/components/directory/EntityInformationGrid.vue';
import { __ } from '@/composables/useTranslation';
import { equipmentInformationFields } from './equipmentDetailPresentation';
import type { EquipmentDetailProps } from '@/types/equipment';

const props =
    defineProps<
        Pick<EquipmentDetailProps, 'equipment' | 'parentLabel' | 'orderType'>
    >();
const fields = computed(() => equipmentInformationFields(props, __));
</script>
<template>
    <h2 class="mb-4 font-semibold">{{ __('equipment.information') }}</h2>
    <EntityInformationGrid :fields="fields" />
</template>
