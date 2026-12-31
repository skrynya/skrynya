<script setup lang="ts">
import { computed } from 'vue';
import ItemQuickPlacementDialog from '@/components/items/ItemQuickPlacementDialog.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { removeContent } from '@/routes/equipments/shelves';
import type { ShelfRoute } from '@/types/shelves';
import ShelfChoiceDialog from './ShelfChoiceDialog.vue';
import ShelfQuantityDialog from './ShelfQuantityDialog.vue';
import { shelfDialogOpen, type ShelfItemDialog } from './useShelfItemDialogs';

const props = defineProps<{
    target: ShelfRoute;
    shelfName: string;
    canManage: boolean;
}>();
const dialog = defineModel<ShelfItemDialog | null>({ required: true });
const emit = defineEmits<{ item: [row: { id: number; name: string }] }>();

const pickOpen = shelfDialogOpen(dialog, 'pick');
const placeOpen = shelfDialogOpen(dialog, 'place');
const quantityOpen = shelfDialogOpen(dialog, 'quantity');
const removeOpen = shelfDialogOpen(dialog, 'remove');
const removeUrl = computed(() =>
    dialog.value?.kind === 'remove'
        ? removeContent.url({
              ...props.target,
              placement: dialog.value.row.placementId,
          })
        : '',
);
const definition = {
    titleKey: 'equipment.remove_content',
    descriptionKey: 'equipment.remove_contents_confirm',
    noticeKeys: [],
    icon: 'log-out',
    confirmLabelKey: 'equipment.remove_content',
    cancelLabelKey: 'access.cancel',
    passwordLabelKey: null,
};
</script>
<template>
    <ShelfChoiceDialog
        v-if="canManage"
        v-model:open="pickOpen"
        :target="target"
        kind="item"
        :shelf-name="shelfName"
        @item="emit('item', $event)"
    />
    <ItemQuickPlacementDialog
        v-if="dialog?.kind === 'place' && canManage"
        :key="dialog.item.id"
        v-model:open="placeOpen"
        :organization-id="target.organization"
        :item="dialog.item"
        destination="shelf"
        :fixed-destination-id="target.shelf"
    />
    <ShelfQuantityDialog
        v-if="
            dialog?.kind === 'quantity' &&
            canManage &&
            dialog.row.canEditQuantity
        "
        :key="'quantity:' + dialog.row.placementId"
        v-model:open="quantityOpen"
        :target="target"
        :row="dialog.row"
    />
    <DeleteConfirmationDialog
        v-if="dialog?.kind === 'remove' && canManage && dialog.row.canRemove"
        :key="'remove:' + dialog.row.placementId"
        v-model:open="removeOpen"
        :definition="definition"
        :name="dialog.row.name"
        :url="removeUrl"
    />
</template>
