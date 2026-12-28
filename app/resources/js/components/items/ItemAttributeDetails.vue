<script setup lang="ts">
import { computed } from 'vue';
import EntityInformationGrid from '@/components/directory/EntityInformationGrid.vue';
import { itemAttributeInformationFields } from './itemInformationFields';
import { __ } from '@/composables/useTranslation';
import type { ItemRow } from '@/types/items';

const props = defineProps<{ attributes: ItemRow['attributes'] }>();
const fields = computed(() =>
    itemAttributeInformationFields(props.attributes, __),
);
</script>

<template>
    <section class="border-t border-border pt-5">
        <h2 class="mb-4 font-semibold">{{ __('item.attributes') }}</h2>
        <EntityInformationGrid :fields="fields" class="sm:grid-cols-2" />
    </section>
</template>
