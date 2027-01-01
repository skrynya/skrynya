<script setup lang="ts">
import EntityQrButton from '@/components/stickers/EntityQrButton.vue';
import { Link } from '@inertiajs/vue3';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import DimensionSummary from '@/components/DimensionSummary.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import type { EquipmentRow } from '@/types/equipment';
defineProps<{
    row: EquipmentRow;
    canEdit: boolean;
    canDelete: boolean;
    selectable?: boolean;
    selected?: boolean;
    selectBusy?: boolean;
}>();
defineEmits<{ edit: []; remove: []; select: [] }>();
</script>
<template>
    <DirectoryImageCard
        :selectable="selectable"
        :selected="selected"
        :select-busy="selectBusy"
        :selection-name="row.name"
        @select="$emit('select')"
    >
        <template v-if="row.imageHeader" #cover
            ><Link :href="row.href" class="block h-24 overflow-hidden bg-muted"
                ><img
                    :src="row.imageHeader"
                    alt=""
                    loading="lazy"
                    class="size-full object-cover" /></Link
        ></template>
        <template #avatar
            ><Link :href="row.href"
                ><WorkspaceAvatar
                    :image="row.image"
                    :icon="row.icon"
                    :color="row.color"
                    fallback="archive"
                    large
                    cover /></Link
        ></template>
        <template #title
            ><Link
                :href="row.href"
                class="font-semibold break-words hover:text-brand"
                >{{ row.name }}</Link
            >
            <p class="mt-1 text-xs text-muted-foreground">
                {{ row.code }}
            </p></template
        >
        <template #actions
            ><div class="flex items-center gap-1">
                <EntityQrButton
                    v-if="row.organizationId"
                    compact
                    :organization-id="row.organizationId"
                    :record="{ type: 'equipment', id: row.id }"
                /><DirectoryRowActions
                    v-if="canEdit || canDelete"
                    :name="row.name"
                    :editable="canEdit && !!row.edit"
                    :deletable="canDelete"
                    compact
                    responsive
                    @edit="$emit('edit')"
                    @remove="$emit('remove')"
                /></div
        ></template>
        <div class="flex flex-wrap gap-2">
            <Badge v-if="row.type" variant="outline"
                ><DynamicIcon :name="row.icon" class="size-3.5" />{{
                    row.type
                }}</Badge
            >
            <Badge v-if="row.sectionsCount !== null" variant="outline"
                ><DynamicIcon name="layers" class="size-3.5" />{{
                    __('equipment.sections_title')
                }}: {{ row.sectionsCount }}</Badge
            >
        </div>
        <DimensionSummary :value="row.dimension" />
    </DirectoryImageCard>
</template>
