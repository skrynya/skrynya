import { describe, expect, it } from 'vitest';
import { bulkSelection } from '@/components/directory/bulkOperations';

describe('bulk selection', () => {
    it('retains other pages and toggles only the current page', () => {
        expect(bulkSelection([1, 2], [2, 3])).toEqual([1, 2, 3]);
        expect(bulkSelection([1, 2, 3], [2, 3])).toEqual([1]);
    });

    it('never expands past the server selection limit', () => {
        expect(
            bulkSelection(
                Array.from({ length: 99 }, (_, i) => i + 1),
                [100, 101],
            ),
        ).toHaveLength(100);
    });
});
