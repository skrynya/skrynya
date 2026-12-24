import { describe, expect, it } from 'vite-plus/test';
import type { WorkspaceCopy, WorkspaceOrganization } from '@/types/workspace';
import {
    organizationSwitcherState,
    organizationSwitchTarget,
} from '@/components/workspace/organizationSwitcherState';

const organizations: WorkspaceOrganization[] = [1, 2].map((id) => ({
    id,
    name: 'Org ' + id,
    icon: null,
    logo: null,
    accentColor: null,
}));
const workspace = {
    organizations,
    activeOrganizationId: 1,
    canViewOrganizations: false,
    canViewActiveOrganization: false,
    copy: {
        organizations: 'Organizations',
        organization_details: 'Details',
    } as WorkspaceCopy,
};

describe('organization switcher', () => {
    it('uses directory permissions and the current organization for its navigation', () => {
        expect(
            organizationSwitcherState(workspace, true, false).directoryLink,
        ).toBeNull();
        expect(
            organizationSwitcherState(
                { ...workspace, canViewActiveOrganization: true },
                true,
                false,
            ).directoryLink,
        ).toEqual({ href: '/organizations/1', label: 'Details' });
        expect(
            organizationSwitcherState(
                {
                    ...workspace,
                    canViewOrganizations: true,
                    canViewActiveOrganization: true,
                },
                true,
                false,
            ).directoryLink,
        ).toEqual({ href: '/organizations', label: 'Organizations' });
        expect(
            organizationSwitcherState(
                {
                    ...workspace,
                    activeOrganizationId: 99,
                    canViewActiveOrganization: true,
                },
                true,
                false,
            ).directoryLink,
        ).toBeNull();
    });

    it('disables unavailable, unverified or pending selection while retaining directory-only access', () => {
        expect(
            organizationSwitcherState(workspace, false, false).disabled,
        ).toBe(true);
        expect(organizationSwitcherState(workspace, true, true).disabled).toBe(
            true,
        );
        expect(
            organizationSwitcherState(
                { ...workspace, organizations: [] },
                true,
                false,
            ).disabled,
        ).toBe(true);
        expect(
            organizationSwitcherState(
                { ...workspace, organizations: [], canViewOrganizations: true },
                true,
                false,
            ).disabled,
        ).toBe(false);
    });

    it('only switches to another listed organization for a verified user', () => {
        expect(organizationSwitchTarget(workspace, '2', true, false)).toBe(2);
        for (const value of ['1', '3', '02', '', 2, null, undefined]) {
            expect(
                organizationSwitchTarget(workspace, value, true, false),
            ).toBeNull();
        }
        expect(
            organizationSwitchTarget(workspace, '2', false, false),
        ).toBeNull();
        expect(organizationSwitchTarget(workspace, '2', true, true)).toBeNull();
    });
});
