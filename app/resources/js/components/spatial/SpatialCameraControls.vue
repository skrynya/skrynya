<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import {
    DEFAULT_CAMERA,
    rotateCamera,
    type SpatialCamera,
} from './spatialCamera';

const camera = defineModel<SpatialCamera>({ required: true });
const directions = [
    { angle: -45, elevation: 0, icon: 'rotate-ccw', label: 'camera_left' },
    { angle: 45, elevation: 0, icon: 'rotate-cw', label: 'camera_right' },
    { angle: 0, elevation: 15, icon: 'arrow-up', label: 'camera_up' },
    { angle: 0, elevation: -15, icon: 'arrow-down', label: 'camera_down' },
];
</script>
<template>
    <div
        class="flex flex-wrap items-center gap-2"
        role="group"
        :aria-label="__('equipment.camera_axes')"
    >
        <Button
            v-for="direction in directions"
            :key="direction.label"
            size="icon"
            variant="outline"
            :aria-label="__('equipment.' + direction.label)"
            :title="__('equipment.' + direction.label)"
            @click="
                camera = rotateCamera(
                    camera,
                    direction.angle,
                    direction.elevation,
                )
            "
            ><DynamicIcon :name="direction.icon"
        /></Button>
        <Button
            size="icon"
            variant="outline"
            :aria-label="__('equipment.camera_reset')"
            :title="__('equipment.camera_reset')"
            @click="camera = { ...DEFAULT_CAMERA }"
        >
            <DynamicIcon name="focus" />
        </Button>
    </div>
</template>
