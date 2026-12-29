<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import SpatialViewControls from '@/components/spatial/SpatialViewControls.vue';
import { __ } from '@/composables/useTranslation';
import type { SpatialView, SpatialSurface } from '@/types/spatial';
import type { SpatialCamera } from '@/components/spatial/spatialCamera';

defineProps<{
    surfaces: SpatialSurface[];
    fixed?: boolean;
    shelfHref?: string | null;
}>();
const focus = defineModel<string>('focus', { required: true });
const view = defineModel<SpatialView>('view', { required: true });
const camera = defineModel<SpatialCamera>('camera', { required: true });
</script>
<template>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-semibold">{{ __('equipment.layout') }}</h2>
        <div class="flex flex-wrap items-center gap-2">
            <select
                v-if="!fixed"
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
                v-if="shelfHref && !fixed"
                as-child
                size="sm"
                variant="outline"
            >
                <Link :href="shelfHref"
                    ><DynamicIcon name="external-link" />{{
                        __('equipment.open_shelf')
                    }}</Link
                >
            </Button>
            <SpatialViewControls v-model:view="view" v-model:camera="camera" />
        </div>
    </div>
</template>
