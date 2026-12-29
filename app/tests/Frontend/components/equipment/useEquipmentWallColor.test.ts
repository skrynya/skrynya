import { expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, reactive } from 'vue';
import { useEquipmentWallColor } from '@/components/equipment/useEquipmentWallColor';
import type {
    EquipmentContext,
    EquipmentRow,
    EquipmentScene,
} from '@/types/equipment';

const { sent } = vi.hoisted(() => ({ sent: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({
    useForm: (initial: { wall_color: string | null }) =>
        reactive({
            ...initial,
            processing: false,
            errors: {},
            defaults: vi.fn(),
            clearErrors: vi.fn(),
            patch(url: string, options: unknown) {
                sent(url, { wall_color: this.wall_color }, options);
            },
        }),
}));

it('previews valid colors, saves and clears the color only for the current cabinet, and discards stale drafts', async () => {
    sent.mockClear();
    const props = reactive({
        context: {
            organization: { id: 10 },
            canEditLayout: true,
        } as EquipmentContext,
        equipment: { id: 20 } as EquipmentRow,
        scene: { wallColor: '#ffd478' } as EquipmentScene,
    });
    const scope = effectScope();
    try {
        const controls = scope.run(() => useEquipmentWallColor(props))!;
        expect(controls.preview.value).toBe('#ffd478');
        expect(controls.canSave.value).toBe(false);
        controls.form.wall_color = '#12';
        expect(controls.valid.value).toBe(false);
        expect(controls.preview.value).toBe('#ffd478');
        controls.save();
        expect(sent).not.toHaveBeenCalled();
        controls.form.wall_color = '#123456';
        expect(controls.preview.value).toBe('#123456');
        expect(controls.canSave.value).toBe(true);
        controls.save();
        expect(sent).toHaveBeenLastCalledWith(
            '/equipments/10/20/layout/color',
            { wall_color: '#123456' },
            { preserveScroll: true, preserveState: true },
        );
        props.scene.wallColor = '#123456';
        await nextTick();
        controls.form.wall_color = null;
        controls.save();
        expect(sent).toHaveBeenLastCalledWith(
            '/equipments/10/20/layout/color',
            { wall_color: null },
            { preserveScroll: true, preserveState: true },
        );
        props.equipment.id = 21;
        props.scene.wallColor = '#665544';
        await nextTick();
        expect(controls.form.wall_color).toBe('#665544');
        expect(controls.canSave.value).toBe(false);
        props.context.canEditLayout = false;
        controls.form.wall_color = '#010203';
        controls.save();
        expect(sent).toHaveBeenCalledTimes(2);
    } finally {
        scope.stop();
    }
});
