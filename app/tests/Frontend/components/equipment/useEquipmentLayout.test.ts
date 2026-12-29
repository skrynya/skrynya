import { expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, reactive, ref } from 'vue';
import {
    useEquipmentLayoutScene,
    type EquipmentLayoutProps,
} from '@/components/equipment/useEquipmentLayoutScene';
import { useEquipmentLayoutPlacement } from '@/components/equipment/useEquipmentLayoutPlacement';
import type {
    EquipmentContext,
    EquipmentRow,
    EquipmentScene,
} from '@/types/equipment';
import type { SpatialObject } from '@/types/spatial';

const { sent } = vi.hoisted(() => ({ sent: vi.fn() }));
vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));
vi.mock('@inertiajs/vue3', () => ({
    useForm: (initial: Record<string, unknown>) =>
        reactive({
            ...initial,
            processing: false,
            errors: {},
            clearErrors: vi.fn(),
            patch(
                this: Record<string, unknown>,
                url: string,
                options: unknown,
            ) {
                sent(
                    url,
                    Object.fromEntries(
                        Object.keys(initial).map((key) => [key, this[key]]),
                    ),
                    options,
                );
            },
        }),
}));

const object = (key: string, editable = true): SpatialObject => ({
    key,
    kind: 'item',
    name: key,
    quantity: '1',
    serial: null,
    dimension: { width: 100, height: 100, depth: 100 },
    pose: null,
    editable,
    included: true,
    removable: editable,
    image: null,
    href: '#',
});
const scene = (): EquipmentScene => ({
    epoch: 'epoch',
    dimension: { width: 600, height: 700, depth: 400 },
    thickness: 18,
    order: 'top_to_bottom',
    objects: [object('item:99')],
    sections: [
        {
            id: 7,
            code: 'section',
            name: 'Section',
            dimension: { width: 564, height: 664, depth: 400 },
            thickness: 18,
            edit: {},
            shelves: [1, 2].map((id) => ({
                id,
                name: 'Shelf ' + id,
                order: id,
                dimension: { width: 564, height: 300, depth: 400 },
                thickness: 18,
                edit: {},
                objects: [object('item:' + id, id === 1)],
            })),
        },
    ],
});
function inputs(initialFocus?: string): EquipmentLayoutProps {
    return reactive({
        context: {
            organization: { id: 10 },
            canEditLayout: true,
        } as EquipmentContext,
        equipment: { id: 20 } as EquipmentRow,
        scene: scene(),
        initialFocus,
    });
}

it('selects exact shelf contents in 3D, preserves drafts across focus and rejects unrelated or read-only moves', async () => {
    const props = inputs();
    const scope = effectScope();
    try {
        const state = scope.run(() =>
            useEquipmentLayoutScene(props, ref(null)),
        )!;
        expect(state.focus.value).toBe('');
        expect(state.editable.value).toBe(false);
        state.view.value = '3d';
        state.select('item:1');
        expect(state.focus.value).toBe('shelf:1');
        expect(state.selected.value).toBe('item:1');
        expect(state.view.value).toBe('3d');
        state.move('item:1', { x: 2500, z: 5000, yMm: 42 });
        state.move('item:2', { x: 1, z: 1 });
        expect(state.effectivePose.value).toMatchObject({
            x: 2500,
            z: 5000,
            yMm: 42,
        });
        state.dragAxis.value = 'y';
        state.select('item:2');
        expect(state.dragAxis.value).toBe('xz');
        expect(state.editable.value).toBe(false);
        const readOnly = state.effectivePose.value;
        state.patch({ yMm: 20 });
        expect(state.effectivePose.value).toEqual(readOnly);
        state.select('item:1');
        expect(state.effectivePose.value).toMatchObject({
            x: 2500,
            z: 5000,
            yMm: 42,
        });
        props.scene = scene();
        await nextTick();
        expect(state.effectivePose.value.yMm).toBe(0);
        props.context.organization.id = 11;
        await nextTick();
        expect(state.selected.value).toBeNull();
        expect(state.focus.value).toBe('');
    } finally {
        scope.stop();
    }
});

it('saves the resolved pose and exact placement scope, including direct contents and clear requests', async () => {
    sent.mockClear();
    const props = inputs('shelf:1');
    const scope = effectScope();
    try {
        const { state, placement } = scope.run(() => {
            const state = useEquipmentLayoutScene(props, ref(null));
            return {
                state,
                placement: useEquipmentLayoutPlacement(props, state),
            };
        })!;
        expect(state.view.value).toBe('top');
        state.select('item:1');
        expect(placement.removal.value).toMatchObject({
            payload: { section_id: 7, shelf_id: 1 },
            url: expect.stringContaining('/equipments/10/20/'),
        });
        const savedPose = state.effectivePose.value;
        placement.save();
        expect(sent).toHaveBeenLastCalledWith(
            '/equipments/10/20/layout',
            expect.objectContaining({
                section_id: 7,
                shelf_id: 1,
                key: 'item:1',
                epoch: 'epoch',
                x: savedPose.x,
                z: savedPose.z,
                clear: false,
            }),
            { preserveScroll: true, preserveState: true },
        );
        state.patch({ x: 4500, z: 2600, pitch: 90, yMm: 12 });
        placement.save(true);
        expect(sent).toHaveBeenLastCalledWith(
            '/equipments/10/20/layout',
            expect.objectContaining({
                section_id: 7,
                shelf_id: 1,
                clear: true,
                x: 4500,
                z: 2600,
                pitch: 90,
                yMm: 12,
            }),
            expect.anything(),
        );
        state.select('item:99');
        placement.save();
        expect(sent).toHaveBeenLastCalledWith(
            '/equipments/10/20/layout',
            expect.objectContaining({
                section_id: null,
                shelf_id: null,
                key: 'item:99',
                clear: false,
            }),
            expect.anything(),
        );
        props.context.canEditLayout = false;
        placement.save();
        expect(sent).toHaveBeenCalledTimes(3);
    } finally {
        scope.stop();
    }
});

it('restricts a standalone shelf to its own objects and sends mutations to its own routes', () => {
    sent.mockClear();
    const props = inputs();
    props.fixedShelfId = 1;
    const scope = effectScope();
    scope.run(() => {
        const state = useEquipmentLayoutScene(props, ref(null));
        const placement = useEquipmentLayoutPlacement(props, state);
        expect(state.focus.value).toBe('shelf:1');
        state.select('item:2');
        expect(state.focus.value).toBe('shelf:1');
        expect(state.selected.value).toBeNull();
        state.select('item:1');
        expect(state.selected.value).toBe('item:1');
        placement.save();
        expect(sent).toHaveBeenLastCalledWith(
            '/equipments/10/20/shelves/1/layout',
            expect.objectContaining({ key: 'item:1' }),
            expect.anything(),
        );
        expect(placement.removal.value).toEqual({
            url: '/equipments/10/20/shelves/1/contents/1',
            payload: { section: 'layout' },
        });
    });
    scope.stop();
});
