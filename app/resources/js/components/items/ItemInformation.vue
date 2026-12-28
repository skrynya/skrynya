<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import EntityInformationGrid from '@/components/directory/EntityInformationGrid.vue';
import { itemInformationFields } from './itemInformationFields';
import DimensionSummary from '@/components/DimensionSummary.vue';
import { __ } from '@/composables/useTranslation';
import type { ItemRow } from '@/types/items';

const props = defineProps<{
    record: ItemRow;
    canAddInformation: boolean;
    canAddAttribute: boolean;
}>();
const emit = defineEmits<{ 'add-information': []; 'add-attribute': [] }>();

const fields = computed(() => itemInformationFields(props.record, __));
</script>
<template>
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold">{{ __('item.information') }}</h2>
            <div
                v-if="canAddInformation || canAddAttribute"
                class="flex flex-wrap items-center gap-2"
            >
                <Button
                    v-if="canAddInformation"
                    size="sm"
                    variant="outline"
                    type="button"
                    @click="emit('add-information')"
                >
                    <DynamicIcon name="plus" />{{ __('item.add_information') }}
                </Button>
                <Button
                    v-if="canAddAttribute"
                    size="sm"
                    variant="outline"
                    type="button"
                    @click="emit('add-attribute')"
                >
                    <DynamicIcon name="sliders-horizontal" />{{
                        __('item.add_attribute')
                    }}
                </Button>
            </div>
        </div>
        <EntityInformationGrid
            :fields="fields"
            class="text-sm sm:grid-cols-2"
        />
        <DimensionSummary :value="record.dimension" class="mt-4" />
        <p v-if="record.description" class="mt-4 text-sm whitespace-pre-wrap">
            {{ record.description }}
        </p>
    </section>
</template>
