<script setup lang="ts">
import { computed } from 'vue';
import EntityInformationGrid from '@/components/directory/EntityInformationGrid.vue';
import { __ } from '@/composables/useTranslation';
import type { ShelfDetailProps } from '@/types/shelves';
import { shelfInformationFields } from './shelfDetailPresentation';

const props = defineProps<Pick<ShelfDetailProps, 'shelf' | 'equipment'>>();
const fields = computed(() => shelfInformationFields(props, __));
</script>
<template>
    <section class="space-y-4">
        <h2 class="font-semibold">{{ __('equipment.information') }}</h2>
        <EntityInformationGrid :fields="fields" class="sm:grid-cols-2" />
    </section>
</template>
