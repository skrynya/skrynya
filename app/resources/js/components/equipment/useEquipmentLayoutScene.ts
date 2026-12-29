import { computed, ref, watch, type Ref } from 'vue';
import { cabinetScene } from './cabinetScene';
import { defaultPose } from '@/components/spatial/sceneGeometry';
import {
    dragPosition,
    type SpatialDragAxis,
    type SpatialDragPosition,
} from '@/components/spatial/spatialDrag';
import {
    DEFAULT_CAMERA,
    type SpatialCamera,
} from '@/components/spatial/spatialCamera';
import { __ } from '@/composables/useTranslation';
import type {
    EquipmentContext,
    EquipmentRow,
    EquipmentScene,
} from '@/types/equipment';
import type { SpatialPose, SpatialView } from '@/types/spatial';

export type EquipmentLayoutProps = {
    context: Pick<EquipmentContext, 'organization' | 'canEditLayout'>;
    equipment: Pick<EquipmentRow, 'id'>;
    scene: EquipmentScene;
    initialFocus?: string | null;
    fixedShelfId?: number;
};

export function useEquipmentLayoutScene(
    props: EquipmentLayoutProps,
    wallColor: Readonly<Ref<string | null>>,
) {
    const initialFocus = () =>
        props.fixedShelfId
            ? 'shelf:' + props.fixedShelfId
            : (props.initialFocus ?? '');
    const focus = ref(initialFocus());
    const view = ref<SpatialView>('front');
    const camera = ref<SpatialCamera>({ ...DEFAULT_CAMERA });
    const selected = ref<string | null>(null);
    const dragAxis = ref<SpatialDragAxis>('xz');
    const drafts = ref<Record<string, SpatialPose>>({});
    const sceneWithColor = computed(() => ({
        ...props.scene,
        wallColor: wallColor.value,
    }));
    const all = computed(() =>
        cabinetScene(
            sceneWithColor.value,
            __('equipment.direct'),
            drafts.value,
        ),
    );
    const rendered = computed(() =>
        cabinetScene(
            sceneWithColor.value,
            __('equipment.direct'),
            drafts.value,
            focus.value || undefined,
        ),
    );
    const surface = computed(() =>
        all.value.surfaces.find((s) => s.key === focus.value),
    );
    const object = computed(() =>
        surface.value?.objects.find(
            (o) => o.included && o.key === selected.value,
        ),
    );
    const editable = computed(
        () =>
            !!(
                props.context.canEditLayout &&
                object.value?.editable &&
                surface.value
            ),
    );
    const pose = computed(() =>
        object.value
            ? (drafts.value[object.value.key] ??
              object.value.pose ??
              defaultPose())
            : defaultPose(),
    );
    const effectivePose = computed(() => {
        const current = pose.value;
        const box = rendered.value.boxes.find(
            (b) => b.key === object.value?.key,
        );
        const local = rendered.value.surfaces[0];
        if (!box || !local) return current;
        const position = dragPosition(box, local, { x: 0, y: 0, z: 0 }, false);
        return {
            ...current,
            x: current.x ?? position.x,
            z: current.z ?? position.z,
        };
    });

    function validateFocus() {
        if (focus.value && !surface.value) focus.value = '';
        if (!object.value) selected.value = null;
    }
    validateFocus();
    if (focus.value) view.value = 'top';

    watch(
        () => props.scene,
        () => {
            drafts.value = {};
            validateFocus();
        },
    );
    watch(
        [
            () => props.context.organization.id,
            () => props.equipment.id,
            () => props.fixedShelfId,
        ],
        () => {
            drafts.value = {};
            selected.value = null;
            focus.value = initialFocus();
            validateFocus();
        },
    );
    // Reset the old selection before selecting an object from another surface.
    watch(
        focus,
        () => {
            selected.value = null;
            dragAxis.value = 'xz';
            if (view.value !== '3d') view.value = focus.value ? 'top' : 'front';
        },
        { flush: 'sync' },
    );

    function select(key: string) {
        const owner = all.value.surfaces.find((s) =>
            s.objects.some((o) => o.included && o.key === key),
        );
        if (!owner || (props.fixedShelfId && owner.key !== initialFocus()))
            return;
        focus.value = owner.key;
        selected.value = key;
    }
    function patch(next: Partial<SpatialPose>) {
        if (!editable.value || !object.value) return;
        drafts.value = {
            ...drafts.value,
            [object.value.key]: { ...effectivePose.value, ...next },
        };
    }
    function move(key: string, position: SpatialDragPosition) {
        if (!editable.value || object.value?.key !== key) return;
        patch(position);
    }
    return {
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
    };
}
