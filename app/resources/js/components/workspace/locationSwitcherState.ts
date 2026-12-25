import type { WorkspaceData } from '@/types/workspace';

type SwitcherWorkspace = Pick<
    WorkspaceData,
    | 'locations'
    | 'activeLocationId'
    | 'canViewLocations'
    | 'activeOrganizationId'
>;

export const allLocationsValue = 'all';

export function locationSwitchTarget(
    workspace: SwitcherWorkspace,
    value: unknown,
    verified: boolean,
    busy: boolean,
): { organization_id: number; location_id: number | null } | undefined {
    if (
        !verified ||
        busy ||
        !workspace.canViewLocations ||
        workspace.activeOrganizationId === null ||
        typeof value !== 'string'
    )
        return;
    const location = workspace.locations.find(({ id }) => String(id) === value);
    if (!location && value !== allLocationsValue) return;
    const id = location?.id ?? null;
    if (id === workspace.activeLocationId) return;
    return { organization_id: workspace.activeOrganizationId, location_id: id };
}
