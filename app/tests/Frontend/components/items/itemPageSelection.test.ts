import { it, expect } from 'vite-plus/test';
import { directoryPageSelection } from '@/components/directory/directoryPageSelection';

it('selects only missing visible items with a partial selection, preserving hidden records', () => {
    expect(directoryPageSelection([1, 2, 3], [2, 20])).toEqual({
        checked: 'mixed',
        all: false,
        hiddenCount: 1,
        change: { item_ids: [1, 3], selected: true },
    });
});
it('deselects only the current page when it is fully selected', () => {
    expect(directoryPageSelection([1, 2], [1, 2, 30])).toEqual({
        checked: true,
        all: true,
        hiddenCount: 1,
        change: { item_ids: [1, 2], selected: false },
    });
    expect(directoryPageSelection([], [30]).checked).toBe(false);
});
