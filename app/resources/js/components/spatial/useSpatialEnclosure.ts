import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useSpatialSelectionForm } from '@/components/spatial/useSpatialSelectionForm';
import {
    dragPosition,
    type SpatialDragAxis,
    type SpatialDragPosition,
} from '@/components/spatial/spatialDrag';
import { defaultPose } from '@/components/spatial/sceneGeometry';
import { spatialEnclosure } from '@/components/spatial/spatialEnclosure';
import {
    DEFAULT_CAMERA,
    type SpatialCamera,
} from '@/components/spatial/spatialCamera';
import type { SpatialSurface, SpatialView, SpatialPose } from '@/types/spatial';

export type SpatialEnclosureProps = {
    surface: SpatialSurface & { epoch: string };
    canEdit: boolean;
    url: string;
};

export function useSpatialEnclosure(props: SpatialEnclosureProps) {
    const view = ref<SpatialView>('3d');
    const camera = ref<SpatialCamera>({ ...DEFAULT_CAMERA });
    const selected = ref<string | null>(null);
    const drafts = ref<Record<string, SpatialPose>>({});
    const axis = ref<SpatialDragAxis>('xz');
    const scene = computed(() => spatialEnclosure(props.surface, drafts.value));
    const membership = useSpatialSelectionForm();
    const form = useForm({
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
    const busy = computed(() => form.processing || membership.form.processing);
    const object = computed(() =>
        props.surface.objects.find(
            (entry) => entry.included && entry.key === selected.value,
        ),
    );
    const editable = computed(
        () => !!(props.canEdit && object.value?.editable),
    );
    const pose = computed(() => {
        const current = object.value
            ? (drafts.value[object.value.key] ??
              object.value.pose ??
              defaultPose())
            : defaultPose();
        const box = scene.value.boxes.find(
            (box) => box.key === object.value?.key,
        );
        if (!box) return current;
        const position = dragPosition(
            box,
            props.surface,
            { x: 0, y: 0, z: 0 },
            false,
        );
        return {
            ...current,
            x: current.x ?? position.x,
            z: current.z ?? position.z,
        };
    });
    function patch(next: Partial<SpatialPose>) {
        if (!editable.value || !object.value) return;
        drafts.value = {
            ...drafts.value,
            [object.value.key]: { ...pose.value, ...next },
        };
    }
    function move(key: string, position: SpatialDragPosition) {
        if (key === object.value?.key) patch(position);
    }
    function toggle(key: string, included: boolean) {
        const entry = props.surface.objects.find((entry) => entry.key === key);
        if (props.canEdit && entry && !busy.value)
            membership.toggle(entry, included, props.surface.epoch, props.url);
    }
    function save(clear = false) {
        if (!editable.value || !object.value || busy.value) return;
        const current = pose.value;
        Object.assign(form, {
            key: object.value.key,
            epoch: props.surface.epoch,
            clear,
            x: current.x ?? 0,
            z: current.z ?? 0,
            yaw: current.yaw ?? 0,
            pitch: current.pitch,
            yMm: current.yMm,
            revision: current.revision,
            generation: current.generation,
        });
        form.patch(props.url, { preserveScroll: true, preserveState: true });
    }
    watch(
        () => props.surface,
        () => {
            drafts.value = {};
            if (!object.value) selected.value = null;
        },
    );
    return {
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
    };
}
