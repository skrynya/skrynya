import { expect, it } from 'vite-plus/test';
import { normalizeQueue } from '@/components/stickers/usePrintQueue';
it('keeps only distinct valid identities without storing item names or untrusted payloads', () => {
    expect(
        normalizeQueue([
            { type: 'item', id: 1, title: 'Private' },
            { type: 'container', id: 1 },
            { type: 'item', id: 1 },
            { type: 'unknown', id: 2 },
            { type: 'item', id: '2' },
        ]),
    ).toEqual([
        { type: 'item', id: 1 },
        { type: 'container', id: 1 },
    ]);
    expect(
        normalizeQueue(
            Array.from({ length: 100 }, (_, i) => ({
                type: 'item',
                id: i + 1,
            })),
        ),
    ).toHaveLength(40);
});
