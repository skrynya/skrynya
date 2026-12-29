import { computed, watch } from 'vue';
import { useSpatialSelectionForm } from '@/components/spatial/useSpatialSelectionForm';
import { useForm } from '@inertiajs/vue3';
import { destroy } from '@/routes/equipments/contents';
import { update } from '@/routes/equipments/layout';
import {
    layout as shelfLayout,
    removeContent as shelfRemove,
} from '@/routes/equipments/shelves';
import type {
    EquipmentLayoutProps,
    useEquipmentLayoutScene,
} from './useEquipmentLayoutScene';

export type EquipmentPlacementRemoval = {
    url: string;
    payload: Record<string, string | number | boolean | null>;
};

export function useEquipmentLayoutPlacement(
    props: EquipmentLayoutProps,
    state: ReturnType<typeof useEquipmentLayoutScene>,
) {
    const membership = useSpatialSelectionForm();
    const form = useForm({
        section_id: null as number | null,
        shelf_id: null as number | null,
        key: '',
        epoch: '',
        clear: false,
        x: 0,
        z: 0,
        yaw: 0,
        pitch: 0,
        yMm: 0,
        revision: null as string | null,
        generation: null as string | null,
    });
    const location = computed(() => {
        const key = state.surface.value?.key;
        const shelfId = key?.startsWith('shelf:')
            ? Number(key.split(':')[1])
            : null;
        const sectionId = shelfId
            ? (props.scene.sections.find((s) =>
                  s.shelves.some((sh) => sh.id === shelfId),
              )?.id ?? null)
            : null;
        return { section_id: sectionId, shelf_id: shelfId };
    });
    const routeParameters = computed(() => ({
        organization: props.context.organization.id,
        equipment: props.equipment.id,
    }));
    const layoutUrl = computed(() =>
        props.fixedShelfId
            ? shelfLayout.url({
                  ...routeParameters.value,
                  shelf: props.fixedShelfId,
              })
            : update.url(routeParameters.value),
    );
    const removal = computed<EquipmentPlacementRemoval | null>(() => {
        if (!state.object.value?.removable || !state.surface.value) return null;
        const placement = Number(state.object.value.key.split(':')[1]);
        if (props.fixedShelfId) {
            return {
                url: shelfRemove.url({
                    ...routeParameters.value,
                    shelf: props.fixedShelfId,
                    placement,
                }),
                payload: { section: 'layout' },
            };
        }
        return {
            url: destroy.url({ ...routeParameters.value, placement }),
            payload: location.value,
        };
    });
    watch(
        [
            state.focus,
            state.selected,
            () => props.context.organization.id,
            () => props.equipment.id,
        ],
        () => {
            form.clearErrors();
            membership.form.clearErrors();
        },
    );

    function save(clear = false) {
        if (
            !state.editable.value ||
            !state.object.value ||
            !state.surface.value ||
            form.processing
        )
            return;
        const pose = state.effectivePose.value;
        Object.assign(form, {
            ...location.value,
            clear,
            key: state.object.value.key,
            epoch: props.scene.epoch,
            x: pose.x ?? 0,
            z: pose.z ?? 0,
            yaw: pose.yaw ?? 0,
            pitch: pose.pitch,
            yMm: pose.yMm,
            revision: pose.revision,
            generation: pose.generation,
        });
        form.patch(layoutUrl.value, {
            preserveScroll: true,
            preserveState: true,
        });
    }
    function toggle(key: string, included: boolean) {
        if (!props.context.canEditLayout || form.processing) return;
        const object = state.surface.value?.objects.find(
            (entry) => entry.key === key,
        );
        if (!object) return;
        membership.toggle(
            object,
            included,
            props.scene.epoch,
            layoutUrl.value,
            location.value,
        );
    }
    return { form, removal, save, membership: membership.form, toggle };
}
