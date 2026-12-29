<script setup lang="ts">
import { computed } from 'vue';
import { show as showShelf } from '@/routes/equipments/shelves';
import InputError from '@/components/InputError.vue';
import SpatialRenderer from '@/components/spatial/SpatialRenderer.vue';
import { __ } from '@/composables/useTranslation';
import EquipmentWallColorControl from './EquipmentWallColorControl.vue';
import EquipmentLayoutToolbar from './EquipmentLayoutToolbar.vue';
import SpatialDragControls from '@/components/spatial/SpatialDragControls.vue';
import EquipmentSurfaceList from './EquipmentSurfaceList.vue';
import SpatialSurfaceContents from '@/components/spatial/SpatialSurfaceContents.vue';
import EquipmentPlacementEditor from './EquipmentPlacementEditor.vue';
import { useEquipmentWallColor } from './useEquipmentWallColor';
import {
    useEquipmentLayoutScene,
    type EquipmentLayoutProps,
} from './useEquipmentLayoutScene';
import { useEquipmentLayoutPlacement } from './useEquipmentLayoutPlacement';

const props = defineProps<EquipmentLayoutProps>();
const {
    form: wallColorForm,
    valid: validWallColor,
    preview: wallColorPreview,
    canSave: canSaveWallColor,
    save: saveWallColor,
} = useEquipmentWallColor(props);
const sceneState = useEquipmentLayoutScene(props, wallColorPreview);
const {
    focus,
    view,
    camera,
    selected,
    dragAxis,
    all,
    rendered,
    surface,
    object,
    editable,
    effectivePose,
    select,
    patch,
    move,
} = sceneState;
const { form, removal, save, membership, toggle } = useEquipmentLayoutPlacement(
    props,
    sceneState,
);
const shelfHref = computed(() => {
    const key = surface.value?.key;
    if (props.fixedShelfId || !key?.startsWith('shelf:')) return null;
    return showShelf.url(
        {
            organization: props.context.organization.id,
            equipment: props.equipment.id,
            shelf: Number(key.split(':')[1]),
        },
        { query: { section: 'layout' } },
    );
});
</script>
<template>
    <div class="space-y-4">
        <EquipmentLayoutToolbar
            v-model:focus="focus"
            v-model:view="view"
            v-model:camera="camera"
            :surfaces="all.surfaces"
            :fixed="!!fixedShelfId"
            :shelf-href="shelfHref"
        />
        <EquipmentWallColorControl
            v-if="!fixedShelfId && !focus && context.canEditLayout"
            v-model="wallColorForm.wall_color"
            :can-save="canSaveWallColor"
            :processing="wallColorForm.processing"
            :error="
                wallColorForm.errors.wall_color ||
                (!validWallColor
                    ? __('equipment.wall_color_invalid')
                    : undefined)
            "
            @save="saveWallColor"
        />
        <p v-if="rendered.schematic" class="text-sm text-muted-foreground">
            {{ __('equipment.schematic') }}
        </p>
        <p v-if="rendered.overflow" class="text-sm text-amber-600">
            {{ __('equipment.overflow') }}
        </p>
        <SpatialDragControls
            v-if="view === '3d'"
            v-model="dragAxis"
            :editable="!!surface && context.canEditLayout"
        />
        <InputError
            v-for="(error, key) in membership.errors"
            :key="key"
            :message="error"
        />
        <SpatialRenderer
            :key="context.organization.id + ':' + equipment.id + ':' + focus"
            :scene="rendered"
            :view="view"
            :angle="camera.angle"
            :elevation="camera.elevation"
            :camera-label="
                __(
                    surface && context.canEditLayout
                        ? 'equipment.drag_3d_hint'
                        : 'equipment.camera_hint',
                )
            "
            :selected="selected"
            :can-drag="!!surface && context.canEditLayout"
            :drag-axis="dragAxis"
            @select="select"
            @move="move"
            @rotate="camera = $event"
        />
        <EquipmentSurfaceList
            v-if="!fixedShelfId && !surface"
            :surfaces="all.surfaces"
            @select="focus = $event"
        />
        <div
            v-if="surface"
            class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]"
        >
            <SpatialSurfaceContents
                :title="__('equipment.layout_visible')"
                :empty="__('equipment.layout_empty')"
                :can-edit="context.canEditLayout"
                :busy="membership.processing || form.processing"
                @toggle="toggle"
                :surface="surface"
                :selected="selected"
                @select="select"
            />
            <EquipmentPlacementEditor
                v-if="object"
                :key="
                    context.organization.id +
                    ':' +
                    equipment.id +
                    ':' +
                    object.key
                "
                :object="object"
                :pose="effectivePose"
                :editable="editable"
                :removal="removal"
                :processing="form.processing || membership.processing"
                :errors="form.errors"
                @patch="patch"
                @save="save"
            />
            <p v-else class="text-sm text-muted-foreground">
                {{ __('equipment.choose_object') }}
            </p>
        </div>
    </div>
</template>
