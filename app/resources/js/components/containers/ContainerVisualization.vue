<script setup lang="ts">
import SpatialEnclosurePanel from '@/components/spatial/SpatialEnclosurePanel.vue';
import { __ } from '@/composables/useTranslation';
import { update } from '@/routes/containers/layout';
import type { SpatialSurface } from '@/types/spatial';

defineProps<{
    surface: SpatialSurface & { epoch: string };
    canEdit: boolean;
    organizationId: number;
    containerId: number;
}>();
</script>
<template>
    <SpatialEnclosurePanel
        :surface="surface"
        :can-edit="canEdit"
        :url="
            update.url({ organization: organizationId, container: containerId })
        "
        :title="__('container.layout')"
        :hint="__('container.layout_hint')"
        :overflow="__('container.layout_overflow')"
    />
</template>
