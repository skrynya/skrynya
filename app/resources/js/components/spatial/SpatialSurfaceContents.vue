<script setup lang="ts">
import { computed } from 'vue';
import SpatialSurfaceObjectRow from './SpatialSurfaceObjectRow.vue';
import { __ } from '@/composables/useTranslation';
import type { SpatialSurface } from '@/types/spatial';

const props = defineProps<{
    surface: SpatialSurface;
    selected: string | null;
    title: string;
    empty: string;
    canEdit?: boolean;
    busy?: boolean;
}>();
const emit = defineEmits<{
    select: [key: string];
    toggle: [key: string, included: boolean];
}>();
const groups = computed(() => [
    {
        key: 'included',
        title: props.title,
        included: true,
        objects: props.surface.objects.filter((entry) => entry.included),
    },
    {
        key: 'available',
        title: __('equipment.layout_available'),
        included: false,
        objects: props.canEdit
            ? props.surface.objects.filter(
                  (entry) => !entry.included && entry.editable,
              )
            : [],
    },
]);
</script>
<template>
    <section class="space-y-4">
        <div
            v-for="group in groups"
            :key="group.key"
            v-show="group.included || group.objects.length"
            class="space-y-2"
        >
            <h3 class="text-sm font-semibold">
                {{ group.title }} · {{ surface.label }} ({{
                    group.objects.length
                }})
            </h3>
            <p
                v-if="group.included && !group.objects.length"
                class="text-sm text-muted-foreground"
            >
                {{ empty }}
            </p>
            <SpatialSurfaceObjectRow
                v-for="entry in group.objects"
                :key="entry.key"
                :entry="entry"
                :selected="selected === entry.key"
                :can-edit="canEdit"
                :busy="busy"
                @select="emit('select', $event)"
                @toggle="(key, included) => emit('toggle', key, included)"
            />
        </div>
    </section>
</template>
