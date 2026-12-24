import * as rolesRoutes from '@/routes/roles';
import * as organizationRolesRoutes from '@/routes/organization-roles';
import * as usersRoutes from '@/routes/users';
import * as membersRoutes from '@/routes/organization-members';
import type { AccessKind, AccessOrganization, AccessRow } from '@/types/access';

export type AccessModalContext = {
    kind: AccessKind;
    organization: AccessOrganization;
    row: AccessRow | null;
    removing: boolean;
};

export type AccessAction =
    | {
          mode: 'delete_role' | 'edit_role' | 'edit_access';
          id: number;
          organizationId: number | null;
      }
    | { mode: 'add_role'; organizationId: number | null }
    | { mode: 'add_member'; organizationId: number }
    | { mode: 'add_user' };

export type AccessFormData = {
    name: string;
    icon: string;
    email: string;
    password: string;
    password_confirmation: string;
    role_ids: number[];
    permission_ids: number[];
    organization_id: number | null;
};

export function resolveAccessAction(
    context: AccessModalContext,
): AccessAction | null {
    const { kind, row, organization, removing } = context;
    const organizationId = organization?.id ?? null;

    if (removing) {
        return kind === 'roles' && row
            ? { mode: 'delete_role', id: row.id, organizationId }
            : null;
    }

    if (kind === 'roles') {
        return row
            ? { mode: 'edit_role', id: row.id, organizationId }
            : { mode: 'add_role', organizationId };
    }

    if (kind !== 'users') return null;

    if (row) return { mode: 'edit_access', id: row.id, organizationId };
    if (organizationId !== null) return { mode: 'add_member', organizationId };

    return { mode: 'add_user' };
}

export function initialAccessForm(
    row: AccessRow | null = null,
    organization: AccessOrganization = null,
): AccessFormData {
    return {
        name: row?.name ?? '',
        icon: row?.icon ?? 'shield-check',
        email: '',
        password: '',
        password_confirmation: '',
        role_ids: [...(row?.roleIds ?? [])],
        permission_ids: [
            ...new Set([
                ...(row?.permissionIds ?? []),
                ...(row?.protected && row.editable
                    ? (row.requiredPermissionIds ?? [])
                    : []),
            ]),
        ],
        organization_id: organization?.id ?? null,
    };
}

export function accessRequest(action: AccessAction, data: AccessFormData) {
    switch (action.mode) {
        case 'add_user':
            return {
                route: usersRoutes.store(),
                data: {
                    name: data.name,
                    email: data.email,
                    password: data.password,
                    password_confirmation: data.password_confirmation,
                },
            };
        case 'add_member':
            return {
                route: membersRoutes.store(action.organizationId),
                data: {
                    email: data.email,
                    role_ids: data.role_ids,
                    permission_ids: data.permission_ids,
                    organization_id: action.organizationId,
                },
            };
        case 'edit_access':
            return {
                route:
                    action.organizationId === null
                        ? usersRoutes.grants(action.id)
                        : membersRoutes.grants({
                              organization: action.organizationId,
                              user: action.id,
                          }),
                data: {
                    role_ids: data.role_ids,
                    permission_ids: data.permission_ids,
                    organization_id: action.organizationId,
                },
            };
        case 'add_role':
            return {
                route:
                    action.organizationId === null
                        ? rolesRoutes.store()
                        : organizationRolesRoutes.store(action.organizationId),
                data: rolePayload(data, action.organizationId),
            };
        case 'edit_role':
            return {
                route:
                    action.organizationId === null
                        ? rolesRoutes.update(action.id)
                        : organizationRolesRoutes.update({
                              organization: action.organizationId,
                              role: action.id,
                          }),
                data: rolePayload(data, action.organizationId),
            };
        case 'delete_role':
            return roleDeleteRequest(action);
    }
}

function rolePayload(data: AccessFormData, organizationId: number | null) {
    return {
        name: data.name,
        icon: data.icon || null,
        permission_ids: data.permission_ids,
        organization_id: organizationId,
    };
}

export function roleDeleteRequest(action: {
    id: number;
    organizationId: number | null;
}) {
    return {
        route:
            action.organizationId === null
                ? rolesRoutes.destroy(action.id)
                : organizationRolesRoutes.destroy({
                      organization: action.organizationId,
                      role: action.id,
                  }),
        data: { organization_id: action.organizationId },
    };
}
