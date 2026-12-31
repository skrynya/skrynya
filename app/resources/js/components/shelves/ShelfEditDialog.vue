<script setup lang="ts">
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import { updateDetails } from '@/routes/equipments/shelves';
import { __ } from '@/composables/useTranslation';
import type { ShelfDetailProps, ShelfRoute } from '@/types/shelves';

defineProps<
    Pick<ShelfDetailProps, 'schema' | 'shelf'> & { target: ShelfRoute }
>();
const open = defineModel<boolean>('open', { required: true });
</script>
<template>
    <SchemaFormDialog
        v-model:open="open"
        :schema="schema"
        mode="edit"
        :initial-values="shelf.edit"
        :url="updateDetails.url(target)"
        method="patch"
        :title="__('equipment.edit_shelf')"
        :description="shelf.name"
        icon="shelving-unit"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        id-prefix="shelf-detail"
    />
</template>
