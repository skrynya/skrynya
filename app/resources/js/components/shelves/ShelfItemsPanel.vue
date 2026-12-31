<script setup lang="ts">
import ContainerContentCards from '@/components/containers/ContainerContentCards.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import type { EntityDirectoryData } from '@/types/entity-pages';
import type { ContainerContentRow } from '@/types/containers';
import type { ShelfRoute } from '@/types/shelves';
import ShelfItemDialogs from './ShelfItemDialogs.vue';
import { useShelfItemDialogs } from './useShelfItemDialogs';

const props = defineProps<{
    target: ShelfRoute;
    shelfName: string;
    contents: EntityDirectoryData<ContainerContentRow>;
    canManage: boolean;
}>();
const { dialog, openPicker, chooseItem, editQuantity, removePlacement } =
    useShelfItemDialogs(props);
</script>
<template>
    <ContainerContentCards
        :page="contents"
        :recursive="false"
        :busy="false"
        @remove="removePlacement"
    >
        <template #toolbar>
            <Button
                v-if="canManage"
                size="sm"
                variant="outline"
                @click="openPicker"
                ><DynamicIcon name="plus" />{{
                    __('equipment.add_shelf_item')
                }}</Button
            >
        </template>
        <template #item-actions="{ item }">
            <Button
                v-if="canManage && item.canEditQuantity"
                size="icon-sm"
                variant="outline"
                :title="__('equipment.edit_placement_quantity')"
                :aria-label="__('equipment.edit_placement_quantity')"
                @click="editQuantity(item)"
                ><DynamicIcon name="pencil"
            /></Button>
        </template>
    </ContainerContentCards>
    <ShelfItemDialogs
        v-model="dialog"
        :target="target"
        :shelf-name="shelfName"
        :can-manage="canManage"
        @item="chooseItem"
    />
</template>
