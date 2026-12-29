<script setup lang="ts">
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import SpatialEnclosurePanel from '@/components/spatial/SpatialEnclosurePanel.vue';
import RoomFootprintEditor from './RoomFootprintEditor.vue';
import { __ } from '@/composables/useTranslation';
import { update } from '@/routes/rooms/layout';
import type { SpatialSurface } from '@/types/spatial';
defineProps<{
    surface: SpatialSurface & { epoch: string; shapeRevision: string };
    canEdit: boolean;
    organizationId: number;
    roomId: number;
}>();
const editingShape = ref(false);
</script>
<template>
    <div class="space-y-4">
        <div v-if="canEdit" class="flex justify-end">
            <Button
                variant="outline"
                size="sm"
                :aria-expanded="editingShape"
                @click="editingShape = !editingShape"
            >
                <DynamicIcon name="pencil" />{{ __('room.layout_edit_shape') }}
            </Button>
        </div>
        <RoomFootprintEditor
            v-if="canEdit && editingShape"
            :surface="surface"
            :organization-id="organizationId"
            :room-id="roomId"
            @close="editingShape = false"
        />
        <SpatialEnclosurePanel
            :surface="surface"
            :can-edit="canEdit"
            :url="update.url({ organization: organizationId, room: roomId })"
            :title="__('room.layout')"
            :hint="__('room.layout_hint')"
            :overflow="__('room.layout_overflow')"
        />
    </div>
</template>
