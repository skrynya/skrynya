<script setup lang="ts">
import ItemPlacement from './ItemPlacement.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import ItemInformationField from './ItemInformationField.vue';
import DimensionSummary from '@/components/DimensionSummary.vue';
import ItemSerials from './ItemSerials.vue';
import ItemGallery from './ItemGallery.vue';
import ItemVariantGroupPanel from './ItemVariantGroupPanel.vue';
import ItemBundlePanel from './ItemBundlePanel.vue';
import { __ } from '@/composables/useTranslation';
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
function attributeValue(value: unknown): string {
    if (value === true) return __('item.yes');
    if (value === false) return __('item.no');
    if (Array.isArray(value)) return value.join(', ');
    if (value && typeof value === 'object')
        return Object.entries(value)
            .map(([key, part]) => key + ': ' + part)
            .join(' · ');
    return String(value ?? '');
}
</script>
<template>
    <div class="space-y-4">
        <section v-if="active === 'overview'" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold">{{ __('item.information') }}</h2>
                <div
                    v-if="canAddInformation || canAddAttribute"
                    class="flex flex-wrap items-center gap-2"
                >
                    <Button
                        v-if="canAddInformation"
                        size="sm"
                        variant="outline"
                        type="button"
                        @click="emit('add-information')"
                    >
                        <DynamicIcon name="plus" />{{
                            __('item.add_information')
                        }}
                    </Button>
                    <Button
                        v-if="canAddAttribute"
                        size="sm"
                        variant="outline"
                        type="button"
                        @click="emit('add-attribute')"
                    >
                        <DynamicIcon name="sliders-horizontal" />{{
                            __('item.add_attribute')
                        }}
                    </Button>
                </div>
            </div>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <ItemInformationField
                    v-for="field in [
                        {
                            label: 'item.quantity',
                            icon: 'boxes',
                            value:
                                record.quantity +
                                (record.unit ? ' ' + record.unit : ''),
                        },
                        {
                            label: 'item.type',
                            value: record.itemType,
                            icon: 'layers',
                        },
                        {
                            label: 'item.brand',
                            value: record.brand,
                            icon: 'award',
                            avatar: record.brandAvatar,
                        },
                        {
                            label: 'item.country',
                            icon: 'globe',
                            value: record.country,
                            flag: record.countryFlag,
                        },
                        {
                            label: 'item.ean',
                            value: record.ean,
                            icon: 'barcode',
                        },
                        {
                            label: 'item.batch_number',
                            icon: 'hash',
                            value: record.batchNumber,
                        },
                        {
                            label: 'item.expires_at',
                            value: record.expiresAt,
                            icon: 'calendar-clock',
                        },
                        {
                            label: 'item.categories',
                            icon: 'folder',
                            value: record.categoryNames.join(', '),
                        },
                        {
                            label: 'item.tags',
                            icon: 'tag',
                            value: record.tagNames.join(', '),
                        },
                    ].filter((field) => field.value)"
                    :key="field.label"
                    :label="__(field.label)"
                    :value="field.value"
                    :icon="field.icon"
                    :flag="field.flag"
                    :avatar="field.avatar"
                />
            </dl>
            <DimensionSummary :value="record.dimension" class="mt-4" />
            <p
                v-if="record.description"
                class="mt-4 text-sm whitespace-pre-wrap"
            >
                {{ record.description }}
            </p>
        </section>
        <section
            v-if="active === 'overview' && record.attributes.length"
            class="border-t border-border pt-5"
        >
            <h2 class="mb-4 font-semibold">{{ __('item.attributes') }}</h2>
            <dl class="grid gap-4 sm:grid-cols-2">
                <ItemInformationField
                    v-for="attribute in record.attributes"
                    :key="attribute.code"
                    :label="attribute.name"
                    :icon="attribute.icon"
                    :value="
                        attribute.displayValue ??
                        attributeValue(attribute.value)
                    "
                    :flag="attribute.flag"
                />
            </dl>
        </section>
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
