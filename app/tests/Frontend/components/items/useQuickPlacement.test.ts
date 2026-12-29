import { effectScope, nextTick, reactive, ref } from 'vue';
import { afterEach, beforeEach, expect, it, vi } from 'vite-plus/test';
import { useQuickPlacement } from '@/components/items/useQuickPlacement';
import type { QuickPlacementData } from '@/components/items/quickPlacementState';
import type { PlacementDestination } from '@/types/items';
import { quickPlace } from '@/routes/items';

const { post, fetchOptions } = vi.hoisted(() => ({
    post: vi.fn(),
    fetchOptions: vi.fn(),
}));
vi.mock('@inertiajs/vue3', () => ({ router: { post } }));
vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

const data: QuickPlacementData = {
    item: {
        id: 12,
        name: 'Tools',
        available: '3.5000',
        fractional: true,
        serialized: false,
        tracked: false,
        eligible: true,
        choices: [],
        unit: 'm',
    },
    destinations: [
        { value: 77, label: 'Box', icon: 'box', disabled: false },
        { value: 88, label: 'Unavailable', icon: 'box', disabled: true },
    ],
};
const response = (body: unknown) => ({ ok: true, json: async () => body });
const settle = async () => {
    await nextTick();
    await Promise.resolve();
    await Promise.resolve();
    await nextTick();
};
function setup(destination: PlacementDestination = 'container') {
    const context = reactive({
        organizationId: 7,
        item: { id: 12 },
        destination,
    });
    const open = ref(true);
    const scope = effectScope();
    return {
        context,
        open,
        scope,
        dialog: scope.run(() => useQuickPlacement(context, open))!,
    };
}

beforeEach(() => {
    post.mockClear();
    fetchOptions.mockReset();
    vi.stubGlobal('window', { location: { origin: 'http://localhost' } });
    vi.stubGlobal('fetch', fetchOptions);
});
afterEach(() => vi.unstubAllGlobals());

it('loads destination metadata, validates stock and submits only one valid placement', async () => {
    fetchOptions.mockResolvedValue(response({ data }));
    const { dialog, open, scope } = setup();
    await settle();
    expect(dialog.data.value).toEqual(data);
    expect(dialog.destinationField.value.props).toMatchObject({
        searchable: true,
        optionAvatars: [
            { value: 77, icon: 'box' },
            { value: 88, icon: 'box' },
        ],
    });
    expect(fetchOptions.mock.calls[0]![0].searchParams.get('destination')).toBe(
        'container',
    );
    dialog.setDestination('88');
    dialog.submit();
    expect(post).not.toHaveBeenCalled();
    dialog.setDestination('77');
    dialog.setQuantity('3.5001');
    expect(dialog.valid.value).toBe(false);
    dialog.setQuantity('0,25');
    expect(dialog.valid.value).toBe(true);
    dialog.submit();
    dialog.submit();
    expect(post).toHaveBeenCalledTimes(1);
    expect(post).toHaveBeenCalledWith(
        quickPlace.url({ organization: 7, item: 12 }),
        {
            destination: 'container',
            destination_id: 77,
            quantity: '0.25',
            serial_number_id: null,
            bundle_instance_id: null,
        },
        expect.objectContaining({ preserveScroll: true }),
    );
    const callbacks = post.mock.calls[0]![2];
    callbacks.onError({ quantity: 'Stock changed' });
    expect(dialog.errors.value).toEqual(['Stock changed']);
    callbacks.onFinish();
    dialog.submit();
    post.mock.calls[1]![2].onSuccess();
    expect(open.value).toBe(false);
    scope.stop();
});

it.each(['serialized', 'tracked'] as const)(
    'requires an available identity and exactly one unit for %s items',
    async (kind) => {
        fetchOptions.mockResolvedValue(
            response({
                data: {
                    ...data,
                    item: {
                        ...data.item,
                        fractional: false,
                        [kind]: true,
                        choices: [{ id: 42, label: 'S1' }],
                    },
                },
            }),
        );
        const { dialog, scope } = setup('room');
        await settle();
        dialog.setDestination(77);
        expect(dialog.identityRequired.value).toBe(true);
        expect(dialog.valid.value).toBe(false);
        dialog.setIdentity(99);
        expect(dialog.valid.value).toBe(false);
        dialog.setIdentity('42');
        expect(dialog.valid.value).toBe(true);
        expect(
            dialog.form[
                kind === 'tracked' ? 'bundle_instance_id' : 'serial_number_id'
            ],
        ).toBe(42);
        expect(
            dialog.form[
                kind === 'tracked' ? 'serial_number_id' : 'bundle_instance_id'
            ],
        ).toBeNull();
        dialog.setQuantity('2');
        expect(dialog.valid.value).toBe(false);
        dialog.setQuantity('0.5');
        expect(dialog.valid.value).toBe(false);
        scope.stop();
    },
);

it('aborts obsolete option loads and ignores stale write callbacks after context changes', async () => {
    let finishOld!: (value: unknown) => void;
    fetchOptions
        .mockReturnValueOnce(
            new Promise((resolve) => {
                finishOld = resolve;
            }),
        )
        .mockResolvedValue(response({ data }));
    const { dialog, context, open, scope } = setup();
    const signal = fetchOptions.mock.calls[0]![1].signal;
    context.organizationId = 8;
    await settle();
    expect(signal.aborted).toBe(true);
    finishOld(response({ data: { ...data, destinations: [] } }));
    await settle();
    expect(dialog.data.value?.destinations).toHaveLength(2);
    dialog.setDestination(77);
    dialog.submit();
    const callbacks = post.mock.calls[0]![2];
    context.destination = 'room';
    await settle();
    expect(dialog.form.destination).toBe('room');
    expect(dialog.form.destination_id).toBeNull();
    callbacks.onError({ quantity: 'Old error' });
    callbacks.onSuccess();
    callbacks.onFinish();
    expect(open.value).toBe(true);
    expect(dialog.errors.value).toEqual([]);
    expect(dialog.busy.value).toBe(false);
    scope.stop();
});

it('fails closed on incomplete options and never submits unavailable stock', async () => {
    fetchOptions
        .mockResolvedValueOnce(response({ data: { item: data.item } }))
        .mockResolvedValueOnce(
            response({
                data: {
                    ...data,
                    item: { ...data.item, eligible: false, available: '0' },
                },
            }),
        );
    const { dialog, context, scope } = setup();
    await settle();
    expect(dialog.failed.value).toBe(true);
    expect(dialog.data.value).toBeNull();
    context.destination = 'room';
    await settle();
    dialog.setDestination(77);
    expect(dialog.valid.value).toBe(false);
    dialog.submit();
    expect(post).not.toHaveBeenCalled();
    scope.stop();
});

it('preselects the exact shelf, requests only that destination and cannot switch to another shelf', async () => {
    fetchOptions.mockResolvedValue(response({ data }));
    const context = reactive({
        organizationId: 7,
        item: { id: 12 },
        destination: 'shelf' as const,
        fixedDestinationId: 77,
    });
    const scope = effectScope();
    const dialog = scope.run(() => useQuickPlacement(context, ref(true)))!;
    await settle();
    expect(
        fetchOptions.mock.calls[0]![0].searchParams.get('destination_id'),
    ).toBe('77');
    expect(dialog.form.destination_id).toBe(77);
    dialog.setDestination(88);
    expect(dialog.form.destination_id).toBe(77);
    dialog.submit();
    expect(post).toHaveBeenCalledWith(
        quickPlace.url({ organization: 7, item: 12 }),
        expect.objectContaining({ destination: 'shelf', destination_id: 77 }),
        expect.anything(),
    );
    scope.stop();
});
