import { index, show } from '@/routes/organizations';
import type { WorkspaceData } from '@/types/workspace';

export type OrganizationDirectoryLink = { href: string; label: string };

type SwitcherWorkspace = Pick<
    WorkspaceData,
    | 'organizations'
    | 'activeOrganizationId'
    | 'canViewOrganizations'
    | 'canViewActiveOrganization'
    | 'copy'
>;

export function organizationSwitcherState(
    workspace: SwitcherWorkspace,
    verified: boolean,
    busy: boolean,
) {
    const current = workspace.organizations.find(
        ({ id }) => id === workspace.activeOrganizationId,
    );
    let directoryLink: OrganizationDirectoryLink | null = null;
    if (workspace.canViewOrganizations) {
        directoryLink = {
            href: index.url(),
            label: workspace.copy.organizations,
        };
    } else if (current && workspace.canViewActiveOrganization) {
        directoryLink = {
            href: show.url(current.id),
            label: workspace.copy.organization_details,
        };
    }

    return {
        current,
        directoryLink,
        disabled:
            busy ||
            !verified ||
            (!workspace.organizations.length && !directoryLink),
    };
}

export function organizationSwitchTarget(
    workspace: SwitcherWorkspace,
    value: unknown,
    verified: boolean,
    busy: boolean,
): number | null {
    if (!verified || busy || typeof value !== 'string') return null;
    const target = workspace.organizations.find(
        ({ id }) => String(id) === value,
    );
    return target && target.id !== workspace.activeOrganizationId
        ? target.id
        : null;
}
