import { describe, expect, it } from 'vite-plus/test';
import { locationFilterQuery } from '@/components/locations/useLocationDirectory';

describe('location filters', () => {
    it('serializes filter values without sending inactive checks or stale pagination', () => {
        expect(
            locationFilterQuery({
                search: '  склади ',
                type: 'internal',
                status: null,
                has_floors: true,
                has_rooms: false,
                sort: 'name-asc',
            }),
        ).toEqual({
            search: 'склади',
            type: 'internal',
            status: undefined,
            has_floors: 1,
            has_rooms: undefined,
            sort: 'name-asc',
        });
    });
});
