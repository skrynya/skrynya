import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, reactive, ref } from 'vue';
import { useBundleRecipeEditor } from '@/components/items/useBundleRecipeEditor';
import { bundleMovementPayload } from '@/components/items/bundleMovement';
import type { BundleDetail } from '@/types/items';

const { patch } = vi.hoisted(() => ({ patch: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({
    useForm: (data: Record<string, unknown>) =>
        reactive({
            ...data,
            errors: {},
            processing: false,
            clearErrors() {
                this.errors = {};
            },
            patch,
        }),
}));

const bundle: BundleDetail = {
    mode: 'physical',
    components: [
        {
            item_id: 1,
            name: 'Serial part',
            quantity: '2',
            stock: '4',
            href: '#serial',
            serialized: true,
        },
        {
            item_id: 2,
            name: 'Standard part',
            quantity: '1',
            stock: '5',
            href: '#standard',
            serialized: false,
        },
    ],
    tracked: true,
    instances: [
        { id: 7, placed: false, serials: [] },
        { id: 8, placed: true, serials: [] },
    ],
    has_more_instances: false,
    available: 2,
    assemble_limit: 2,
    disassemble_limit: 1,
};
const result = (data: { id: number; label: string }[]) => ({
    ok: true,
    json: async () => ({ data }),
});

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
});

describe('bundle recipe editor', () => {
    it('resets from current props on open, masks chosen components, and never uses a stale search response', async () => {
        vi.useFakeTimers();
        vi.stubGlobal('window', {
            location: { origin: 'http://skrynya.test', search: '' },
        });
        let resolveStale: (value: ReturnType<typeof result>) => void = () => {};
        const fetcher = vi
            .fn()
            .mockImplementationOnce(
                () =>
                    new Promise((resolve) => {
                        resolveStale = resolve;
                    }),
            )
            .mockResolvedValueOnce(
                result([
                    { id: 1, label: 'Chosen' },
                    { id: 3, label: 'New part' },
                ]),
            )
            .mockResolvedValue(result([{ id: 4, label: 'Current mode' }]));
        vi.stubGlobal('fetch', fetcher);
        const props = reactive({
            organizationId: 9,
            itemId: 10,
            bundle,
            allowed: true,
        });
        const open = ref(false);
        const scope = effectScope();
        try {
            const editor = scope.run(() => useBundleRecipeEditor(props, open))!;
            expect(fetcher).not.toHaveBeenCalled();
            open.value = true;
            await nextTick();
            await vi.advanceTimersByTimeAsync(0);
            expect(editor.recipe.components).toEqual([
                { item_id: 1, quantity: '2' },
                { item_id: 2, quantity: '1' },
            ]);
            const firstSignal = fetcher.mock.calls[0][1].signal as AbortSignal;
            editor.search.value = ' New ';
            await nextTick();
            expect(firstSignal.aborted).toBe(true);
            await vi.advanceTimersByTimeAsync(200);
            const url = fetcher.mock.calls[1][0] as URL;
            expect(url.searchParams.get('search')).toBe('New');
            expect(url.searchParams.get('mode')).toBe('physical');
            expect(editor.options.value.map((option) => option.value)).toEqual([
                3,
            ]);
            resolveStale(result([{ id: 99, label: 'Stale' }]));
            await Promise.resolve();
            await Promise.resolve();
            expect(editor.options.value.map((option) => option.value)).toEqual([
                3,
            ]);
            editor.add(3);
            editor.add(3);
            expect(
                editor.recipe.components.filter((line) => line.item_id === 3),
            ).toHaveLength(1);
            expect(editor.options.value).toEqual([]);
            editor.remove(3);
            expect(editor.options.value.map((option) => option.value)).toEqual([
                3,
            ]);
            editor.recipe.mode = 'virtual';
            await nextTick();
            await vi.advanceTimersByTimeAsync(200);
            expect(
                (fetcher.mock.calls[2][0] as URL).searchParams.get('mode'),
            ).toBe('virtual');
            props.allowed = false;
            editor.submit();
            expect(patch).not.toHaveBeenCalled();
            props.allowed = true;
            editor.submit();
            expect(patch).toHaveBeenCalledTimes(1);
            open.value = false;
            await nextTick();
            expect(editor.loading.value).toBe(false);
            expect(editor.options.value).toEqual([]);
            props.bundle = { ...bundle, components: [bundle.components[1]] };
            open.value = true;
            await nextTick();
            expect(editor.recipe.components).toEqual([
                { item_id: 2, quantity: '1' },
            ]);
        } finally {
            scope.stop();
        }
    });
});

describe('bundle movement payload', () => {
    it('sends an exact serial set only after all requirements are fulfilled', () => {
        expect(
            bundleMovementPayload(
                bundle,
                'assemble',
                true,
                '1',
                { 1: [11] },
                null,
            ),
        ).toBeNull();
        expect(
            bundleMovementPayload(
                bundle,
                'assemble',
                true,
                '1',
                { 1: [11, 11] },
                null,
            ),
        ).toBeNull();
        expect(
            bundleMovementPayload(
                bundle,
                'assemble',
                true,
                '1',
                { 1: [11, 12], 99: [13] },
                null,
            ),
        ).toEqual({ quantity: 1, serial_ids: [11, 12] });
        expect(
            bundleMovementPayload(
                bundle,
                'assemble',
                false,
                '1',
                { 1: [11, 12] },
                null,
            ),
        ).toBeNull();
    });

    it('requires a present unplaced instance to disassemble a tracked bundle and an integer quantity otherwise', () => {
        expect(
            bundleMovementPayload(bundle, 'disassemble', true, '1', {}, 7),
        ).toEqual({ quantity: 1, instance_id: 7 });
        expect(
            bundleMovementPayload(bundle, 'disassemble', true, '1', {}, 8),
        ).toBeNull();
        expect(
            bundleMovementPayload(bundle, 'disassemble', true, '1', {}, 9),
        ).toBeNull();
        const untracked = { ...bundle, tracked: false };
        expect(
            bundleMovementPayload(untracked, 'assemble', true, '2', {}, null),
        ).toEqual({ quantity: '2' });
        expect(
            bundleMovementPayload(untracked, 'assemble', true, '1.5', {}, null),
        ).toBeNull();
        expect(
            bundleMovementPayload(untracked, 'assemble', true, '3', {}, null),
        ).toBeNull();
        expect(
            bundleMovementPayload(
                { ...untracked, mode: 'virtual' },
                'assemble',
                true,
                '1',
                {},
                null,
            ),
        ).toBeNull();
    });
});
