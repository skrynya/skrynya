<script setup lang="ts">
import ItemInformation from './ItemInformation.vue';
import ItemAttributeDetails from './ItemAttributeDetails.vue';
import ItemContainerPlacements from './ItemContainerPlacements.vue';
import ItemPlacement from './ItemPlacement.vue';
import ItemSerials from './ItemSerials.vue';
import ItemGallery from './ItemGallery.vue';
import ItemVariantGroupPanel from './ItemVariantGroupPanel.vue';
import ItemBundlePanel from './ItemBundlePanel.vue';
import type { ItemDetailProps } from '@/types/items';
defineProps<
    Pick<
        ItemDetailProps,
        | 'organization'
        | 'record'
        | 'bundle'
        | 'canManageBundleSerials'
        | 'bundleInstanceOptions'
        | 'variantGroup'
        | 'canManageVariants'
        | 'variantGroups'
        | 'variantAxes'
        | 'rooms'
        | 'containers'
        | 'equipmentPlacements'
        | 'serials'
        | 'canViewRooms'
        | 'canViewSerialNumbers'
        | 'canPlace'
        | 'serialized'
        | 'allowsFractionalQuantity'
        | 'roomOptions'
        | 'serialOptions'
        | 'canAddSerial'
        | 'canRemoveSerial'
        | 'gallery'
        | 'galleryLimit'
        | 'canEdit'
        | 'logoCopy'
    > & {
        active: string | null;
        canAddInformation: boolean;
        canAddAttribute: boolean;
    }
>();
const emit = defineEmits<{ 'add-information': []; 'add-attribute': [] }>();
</script>
<template>
    <div class="space-y-4">
        <template v-if="active === 'overview'">
            <ItemInformation
                :record="record"
                :can-add-information="canAddInformation"
                :can-add-attribute="canAddAttribute"
                @add-information="emit('add-information')"
                @add-attribute="emit('add-attribute')"
            />
            <ItemAttributeDetails
                v-if="record.attributes.length"
                :attributes="record.attributes"
            />
        </template>
        <ItemVariantGroupPanel
            v-else-if="
                active === 'variants' && (variantGroup || canManageVariants)
            "
            class="border-0! p-0!"
            :organization="organization"
            :record="record"
            :group="variantGroup"
            :groups="variantGroups"
            :axes="variantAxes"
            :editable="canManageVariants"
        />
        <ItemBundlePanel
            v-else-if="active === 'bundle' && bundle"
            class="border-0! p-0!"
            :organization="organization"
            :record="record"
            :bundle="bundle"
            :can-manage-serials="canManageBundleSerials"
            :editable="canEdit"
        />
        <ItemGallery
            v-else-if="active === 'gallery'"
            class="border-0! p-0!"
            :organization="organization"
            :record="record"
            :gallery="gallery"
            :gallery-limit="galleryLimit"
            :can-edit="canEdit"
            :logo-copy="logoCopy"
        />
        <ItemPlacement
            v-else-if="
                active === 'rooms' &&
                canViewRooms &&
                record.bundleMode !== 'virtual'
            "
            class="border-0! p-0!"
            :organization="organization"
            :record="record"
            :rooms="rooms"
            :can-place="canPlace"
            :serialized="serialized"
            :tracked-bundle="bundle?.tracked ?? false"
            :bundle-instance-options="bundleInstanceOptions"
            :allows-fractional-quantity="allowsFractionalQuantity"
            :room-options="roomOptions"
            :serial-options="serialOptions"
        />
        <ItemContainerPlacements
            v-else-if="active === 'containers' && containers?.length"
            :containers="containers"
        />
        <ItemContainerPlacements
            v-else-if="active === 'equipment' && equipmentPlacements?.length"
            :containers="equipmentPlacements"
            title-key="equipment.title"
            icon="archive"
        />
        <ItemSerials
            v-else-if="
                active === 'serials' &&
                canViewSerialNumbers &&
                record.bundleMode == null
            "
            class="border-0! p-0!"
            :organization="organization"
            :record="record"
            :serials="serials"
            :can-add-serial="canAddSerial"
            :can-remove-serial="canRemoveSerial"
        />
    </div>
</template>
