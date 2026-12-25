import { describe, expect, it } from 'vite-plus/test';
import { locationSwitchTarget } from '@/components/workspace/locationSwitcherState';

const workspace = {
    activeOrganizationId: 10,
    activeLocationId: 1,
    canViewLocations: true,
    locations: [1, 2].map((id) => ({
        id,
        name: String(id),
        icon: null,
        image: null,
    })),
};

describe('location switcher', () => {
    it('only switches to a different listed location or clears selection', () => {
        expect(locationSwitchTarget(workspace, '2', true, false)).toEqual({
            organization_id: 10,
            location_id: 2,
        });
        expect(locationSwitchTarget(workspace, 'all', true, false)).toEqual({
            organization_id: 10,
            location_id: null,
        });
        for (const value of ['1', '3', '02', '', 2, null, undefined]) {
            expect(
                locationSwitchTarget(workspace, value, true, false),
            ).toBeUndefined();
        }
        expect(
            locationSwitchTarget(
                { ...workspace, activeLocationId: null },
                'all',
                true,
                false,
            ),
        ).toBeUndefined();
    });

    it('will not issue selection without a permitted organization or while busy', () => {
        expect(
            locationSwitchTarget(workspace, '2', false, false),
        ).toBeUndefined();
        expect(
            locationSwitchTarget(workspace, '2', true, true),
        ).toBeUndefined();
        expect(
            locationSwitchTarget(
                { ...workspace, activeOrganizationId: null },
                '2',
                true,
                false,
            ),
        ).toBeUndefined();
        expect(
            locationSwitchTarget(
                { ...workspace, canViewLocations: false },
                '2',
                true,
                false,
            ),
        ).toBeUndefined();
    });
});
