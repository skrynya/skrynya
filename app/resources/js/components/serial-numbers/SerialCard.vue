<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import EntityQrButton from '@/components/stickers/EntityQrButton.vue';
import PrintQueueButton from '@/components/stickers/PrintQueueButton.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import type { SerialRow } from '@/types/serial-numbers';

defineProps<{
    row: SerialRow;
    organizationId: number;
    editable: boolean;
    deletable: boolean;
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
        :selection-name="row.serial_number"
        @select="$emit('select')"
    >
        <template #avatar>
            <WorkspaceAvatar
                :image="row.image ?? row.item.image"
                fallback="hash"
                size="large"
                cover
            />
        </template>
        <template #title>
            <Link
                :href="row.href"
                class="block min-w-0 font-semibold break-all hover:text-brand"
                >{{ row.serial_number }}</Link
            >
            <p class="text-sm break-words text-muted-foreground">
                {{ row.item.name }}
            </p>
        </template>
        <template #actions>
            <DirectoryRowActions
                :name="row.serial_number"
                :editable="editable"
                :deletable="deletable && row.canRemove"
                responsive
                @edit="$emit('edit')"
                @remove="$emit('remove')"
            />
        </template>
        <div class="flex flex-wrap items-center gap-2">
            <Badge variant="outline" class="gap-1.5"
                ><DynamicIcon :name="row.statusIcon" class="size-3.5" />{{
                    __('item.serial_status.' + row.status)
                }}</Badge
            >
            <Badge v-if="row.location" variant="outline" class="gap-1.5"
                ><DynamicIcon :name="row.location.icon" class="size-3.5" />{{
                    row.location.label
                }}</Badge
            >
            <EntityQrButton
                compact
                :organization-id="organizationId"
                :record="{ type: 'serial_number', id: row.id }"
            />
            <PrintQueueButton
                compact
                :organization-id="organizationId"
                :record="{ type: 'serial_number', id: row.id }"
            />
        </div>
    </DirectoryImageCard>
</template>
