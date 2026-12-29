<script setup lang="ts">
import { Button } from '@/components/ui/button';
import SpatialCameraControls from '@/components/spatial/SpatialCameraControls.vue';
import { __ } from '@/composables/useTranslation';
import type { SpatialView, SpatialSurface } from '@/types/spatial';
import type { SpatialCamera } from '@/components/spatial/spatialCamera';

defineProps<{ surfaces: SpatialSurface[] }>();
const focus = defineModel<string>('focus', { required: true });
const view = defineModel<SpatialView>('view', { required: true });
const camera = defineModel<SpatialCamera>('camera', { required: true });
</script>
<template>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-semibold">{{ __('equipment.layout') }}</h2>
        <div class="flex flex-wrap items-center gap-2">
            <select
                v-model="focus"
                class="max-w-full rounded-lg border bg-card px-3 py-2 text-sm"
                :aria-label="__('equipment.shelves')"
            >
                <option value="">{{ __('equipment.whole') }}</option>
                <option v-for="s in surfaces" :key="s.key" :value="s.key">
                    {{ s.label }}
                </option>
            </select>
            <Button
                v-for="mode in ['front', 'top', '3d'] as const"
                :key="mode"
                size="sm"
                :variant="view === mode ? 'default' : 'outline'"
                @click="view = mode"
                >{{
                    __('equipment.' + (mode === '3d' ? 'perspective' : mode))
                }}</Button
            >
            <SpatialCameraControls v-if="view === '3d'" v-model="camera" />
        </div>
    </div>
</template>
