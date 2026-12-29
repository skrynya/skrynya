<script setup lang="ts">
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import InputError from '@/components/InputError.vue';
import SpatialPoseFields from '@/components/spatial/SpatialPoseFields.vue';
import SpatialRenderer from '@/components/spatial/SpatialRenderer.vue';
import SpatialViewControls from '@/components/spatial/SpatialViewControls.vue';
import SpatialSurfaceContents from '@/components/spatial/SpatialSurfaceContents.vue';
import SpatialDragControls from '@/components/spatial/SpatialDragControls.vue';
import { Link } from '@inertiajs/vue3';
import { __ } from '@/composables/useTranslation';
import {
    useSpatialEnclosure,
    type SpatialEnclosureProps,
} from './useSpatialEnclosure';

const props = defineProps<
    SpatialEnclosureProps & { title: string; hint: string; overflow: string }
>();
const {
    view,
    camera,
    selected,
    axis,
    scene,
    membership,
    form,
    busy,
    object,
    editable,
    pose,
    patch,
    move,
    toggle,
    save,
} = useSpatialEnclosure(props);
</script>
<template>
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold">{{ title }}</h2>
            <SpatialViewControls v-model:view="view" v-model:camera="camera" />
        </div>
        <p class="text-sm text-muted-foreground">
            {{ hint }}
        </p>
        <p v-if="scene.schematic" class="text-sm text-muted-foreground">
            {{ __('equipment.schematic') }}
        </p>
        <p v-if="scene.overflow" class="text-sm text-warning-text">
            {{ overflow }}
        </p>
        <SpatialDragControls
            v-if="view === '3d'"
            v-model="axis"
            :editable="canEdit"
        />
        <InputError
            v-for="(error, key) in membership.form.errors"
            :key="'membership:' + key"
            :message="error"
        />
        <InputError
            v-for="(error, key) in form.errors"
            :key="'pose:' + key"
            :message="error"
        />
        <SpatialRenderer
            :scene="scene"
            :view="view"
            :angle="camera.angle"
            :elevation="camera.elevation"
            :camera-label="__('equipment.camera_hint')"
            :selected="selected"
            :can-drag="canEdit"
            :drag-axis="axis"
            @move="move"
            @select="selected = $event"
            @rotate="camera = $event"
        />
        <div class="grid gap-4 @min-[42rem]:grid-cols-2">
            <SpatialSurfaceContents
                :surface="surface"
                :selected="selected"
                :title="__('equipment.layout_visible')"
                :empty="__('equipment.layout_empty')"
                :can-edit="canEdit"
                :busy="busy"
                @toggle="toggle"
                @select="selected = $event"
            />
            <div
                v-if="object"
                class="space-y-2 self-start rounded-lg border p-4 text-sm"
            >
                <Link
                    :href="object.href"
                    class="font-semibold text-brand hover:underline"
                    >{{ object.name }}</Link
                >
                <p class="text-muted-foreground">
                    {{ __('container.layout_dimensions') }}:
                    {{
                        [
                            object.dimension.width,
                            object.dimension.depth,
                            object.dimension.height,
                        ]
                            .map((v) => v ?? '—')
                            .join(' × ')
                    }}
                    {{ __('measurements.units.mm') }}
                </p>
                <SpatialPoseFields
                    v-if="editable"
                    :pose="pose"
                    @patch="patch"
                />
                <div v-if="editable" class="flex flex-wrap gap-2">
                    <Button size="sm" :disabled="busy" @click="save()"
                        ><DynamicIcon name="check" />{{
                            __('equipment.save_position')
                        }}</Button
                    >
                    <Button
                        size="sm"
                        variant="outline"
                        :disabled="busy"
                        @click="save(true)"
                        ><DynamicIcon name="rotate-ccw" />{{
                            __('equipment.reset_position')
                        }}</Button
                    >
                </div>
                <Link
                    :href="object.href"
                    class="inline-flex text-brand hover:underline"
                    >{{
                        __(
                            object.kind === 'container'
                                ? 'container.layout_open_container'
                                : object.kind === 'equipment'
                                  ? 'room.layout_open_equipment'
                                  : 'container.layout_open_item',
                        )
                    }}</Link
                >
            </div>
            <p v-else class="text-sm text-muted-foreground">
                {{ __('container.layout_select') }}
            </p>
        </div>
    </section>
</template>
