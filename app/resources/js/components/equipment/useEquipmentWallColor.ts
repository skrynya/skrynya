import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { color } from '@/routes/equipments/layout';
import type {
    EquipmentContext,
    EquipmentRow,
    EquipmentScene,
} from '@/types/equipment';

export function isWallColor(value: string | null): boolean {
    return value === null || /^#[0-9a-fA-F]{6}$/.test(value);
}

export function useEquipmentWallColor(props: {
    context: Pick<EquipmentContext, 'organization' | 'canEditLayout'>;
    equipment: Pick<EquipmentRow, 'id'>;
    scene: EquipmentScene;
}) {
    const saved = computed(() => props.scene.wallColor ?? null);
    const form = useForm<{ wall_color: string | null }>({
        wall_color: saved.value,
    });
    const valid = computed(() => isWallColor(form.wall_color));
    const preview = computed(() =>
        valid.value ? form.wall_color : saved.value,
    );
    const canSave = computed(
        () =>
            props.context.canEditLayout &&
            valid.value &&
            !form.processing &&
            form.wall_color?.toLowerCase() !== saved.value?.toLowerCase(),
    );

    watch(
        () => [props.context.organization.id, props.equipment.id, saved.value],
        () => {
            form.wall_color = saved.value;
            form.defaults('wall_color', saved.value);
            form.clearErrors();
        },
    );

    function save() {
        if (!canSave.value) return;
        form.clearErrors();
        form.patch(
            color.url({
                organization: props.context.organization.id,
                equipment: props.equipment.id,
            }),
            { preserveScroll: true, preserveState: true },
        );
    }
    return { form, valid, preview, canSave, save };
}
