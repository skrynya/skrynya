<script setup lang="ts">
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import InputError from '@/components/InputError.vue';
import SpatialPoseFields from '@/components/spatial/SpatialPoseFields.vue';
import { __ } from '@/composables/useTranslation';
import type { SpatialObject, SpatialPose } from '@/types/spatial';
import type { EquipmentPlacementRemoval } from './useEquipmentLayoutPlacement';

defineProps<{
    object: SpatialObject;
    pose: SpatialPose;
    editable: boolean;
    removal: EquipmentPlacementRemoval | null;
    processing: boolean;
    errors: Record<string, string | undefined>;
}>();
const emit = defineEmits<{
    patch: [next: Partial<SpatialPose>];
    save: [clear: boolean];
}>();
const removeOpen = ref(false);
const removeDefinition = {
    titleKey: 'equipment.remove_content',
    descriptionKey: 'equipment.remove_contents_confirm',
    noticeKeys: [],
    icon: 'trash-2',
    confirmLabelKey: 'access.delete',
    cancelLabelKey: 'access.cancel',
    passwordLabelKey: null,
};
</script>
<template>
    <section class="space-y-3 rounded-lg border p-4">
        <Link :href="object.href" class="font-semibold hover:text-brand">{{
            object.name
        }}</Link>
        <SpatialPoseFields
            v-if="editable"
            :pose="pose"
            @patch="emit('patch', $event)"
        />
        <Button
            v-if="editable"
            :disabled="processing"
            size="sm"
            @click="emit('save', false)"
            ><DynamicIcon name="check" />{{
                __('equipment.save_position')
            }}</Button
        >
        <Button
            v-if="removal"
            variant="outline"
            size="sm"
            @click="removeOpen = true"
            ><DynamicIcon name="trash-2" />{{
                __('equipment.remove_content')
            }}</Button
        >
        <DeleteConfirmationDialog
            v-if="removal"
            v-model:open="removeOpen"
            :definition="removeDefinition"
            :name="object.name"
            :url="removal.url"
            :payload="removal.payload"
        />
        <Button
            v-if="editable && object.pose"
            variant="outline"
            size="sm"
            :disabled="processing"
            @click="emit('save', true)"
            ><DynamicIcon name="rotate-ccw" />{{
                __('equipment.reset_position')
            }}</Button
        >
        <InputError
            v-for="(error, key) in errors"
            :key="key"
            :message="error"
        />
    </section>
</template>
