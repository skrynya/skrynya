import { it, expect } from 'vite-plus/test';
import { itemPageSelection } from '@/components/items/itemPageSelection';

it('selects only missing visible items with a partial selection, preserving hidden records', () => {
    expect(itemPageSelection([1, 2, 3], [2, 20])).toEqual({
        checked: 'mixed',
        all: false,
        hiddenCount: 1,
        change: { item_ids: [1, 3], selected: true },
    });
});
it('deselects only the current page when it is fully selected', () => {
    expect(itemPageSelection([1, 2], [1, 2, 30])).toEqual({
        checked: true,
        all: true,
        hiddenCount: 1,
        change: { item_ids: [1, 2], selected: false },
    });
    expect(itemPageSelection([], [30]).checked).toBe(false);
});
