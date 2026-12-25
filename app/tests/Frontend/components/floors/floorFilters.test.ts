import { describe, expect, it } from 'vite-plus/test';
import { floorFilterQuery } from '@/components/floors/useFloorDirectory';
import type { FloorFilters } from '@/types/floors';
const filters: FloorFilters = {
    search: '  basement ',
    location_id: 123,
    sort: 'number-desc',
    has_rooms: true,
    has_equipments: false,
    has_containers: true,
};
describe('floor filters', () => {
    it('serializes organization-scoped location and structure filters', () => {
        expect(floorFilterQuery(filters)).toEqual({
            search: 'basement',
            location_id: 123,
            sort: 'number-desc',
            has_rooms: 1,
            has_equipments: undefined,
            has_containers: 1,
        });
        expect(
            floorFilterQuery({ ...filters, location_id: null }).location_id,
        ).toBe('');
    });
});
