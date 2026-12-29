<script setup lang="ts">
import { Button } from '@/components/ui/button';
import SpatialCameraControls from './SpatialCameraControls.vue';
import { __ } from '@/composables/useTranslation';
import type { SpatialView } from '@/types/spatial';
import type { SpatialCamera } from './spatialCamera';

const view = defineModel<SpatialView>('view', { required: true });
const camera = defineModel<SpatialCamera>('camera', { required: true });
</script>
<template>
    <div class="flex flex-wrap items-center gap-2">
        <Button
            v-for="mode in ['front', 'top', '3d'] as const"
            :key="mode"
            size="sm"
            :variant="view === mode ? 'default' : 'outline'"
            @click="view = mode"
        >
            {{ __('equipment.' + (mode === '3d' ? 'perspective' : mode)) }}
        </Button>
        <SpatialCameraControls v-if="view === '3d'" v-model="camera" />
    </div>
</template>
