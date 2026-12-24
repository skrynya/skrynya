import { describe, expect, it } from 'vite-plus/test';
import {
    accessRequest,
    initialAccessForm,
    resolveAccessAction,
} from '@/components/access/accessModalActions';
import type { AccessModalContext } from '@/components/access/accessModalActions';

const organization = { id: 101, name: 'Organization' };
const row = { id: 202, name: 'Record', roleIds: [301], permissionIds: [401] };
const data = {
    ...initialAccessForm(row, organization),
    email: 'person@example.test',
    password: 'example-password',
    password_confirmation: 'example-password',
    icon: '',
};
const grants = { role_ids: [301], permission_ids: [401] };
const role = { name: 'Record', icon: null, permission_ids: [401] };

type Case = {
    context: AccessModalContext;
    mode: string;
    method: string;
    url: string;
    payload: object;
};

const cases: Case[] = [
    {
        context: {
            kind: 'users',
            organization: null,
            row: null,
            removing: false,
        },
        mode: 'add_user',
        method: 'post',
        url: '/access/users',
        payload: {
            name: 'Record',
            email: 'person@example.test',
            password: 'example-password',
            password_confirmation: 'example-password',
        },
    },
    {
        context: { kind: 'users', organization, row: null, removing: false },
        mode: 'add_member',
        method: 'post',
        url: '/organizations/101/members',
        payload: {
            email: 'person@example.test',
            ...grants,
            organization_id: 101,
        },
    },
    {
        context: { kind: 'users', organization: null, row, removing: false },
        mode: 'edit_access',
        method: 'patch',
        url: '/access/users/202/grants',
        payload: { ...grants, organization_id: null },
    },
    {
        context: { kind: 'users', organization, row, removing: false },
        mode: 'edit_access',
        method: 'patch',
        url: '/organizations/101/members/202/grants',
        payload: { ...grants, organization_id: 101 },
    },
    {
        context: {
            kind: 'roles',
            organization: null,
            row: null,
            removing: false,
        },
        mode: 'add_role',
        method: 'post',
        url: '/access/roles',
        payload: { ...role, organization_id: null },
    },
    {
        context: { kind: 'roles', organization, row: null, removing: false },
        mode: 'add_role',
        method: 'post',
        url: '/organizations/101/roles',
        payload: { ...role, organization_id: 101 },
    },
    {
        context: { kind: 'roles', organization: null, row, removing: false },
        mode: 'edit_role',
        method: 'patch',
        url: '/access/roles/202',
        payload: { ...role, organization_id: null },
    },
    {
        context: { kind: 'roles', organization, row, removing: false },
        mode: 'edit_role',
        method: 'patch',
        url: '/organizations/101/roles/202',
        payload: { ...role, organization_id: 101 },
    },
    {
        context: { kind: 'roles', organization: null, row, removing: true },
        mode: 'delete_role',
        method: 'delete',
        url: '/access/roles/202',
        payload: { organization_id: null },
    },
    {
        context: { kind: 'roles', organization, row, removing: true },
        mode: 'delete_role',
        method: 'delete',
        url: '/organizations/101/roles/202',
        payload: { organization_id: 101 },
    },
];

describe('access modal actions', () => {
    it.each(cases)(
        '$mode: $method $url sends only the allowed fields',
        ({ context, mode, method, url, payload }) => {
            const action = resolveAccessAction(context);
            expect(action?.mode).toBe(mode);
            if (!action) throw new Error('Expected an action');

            expect(accessRequest(action, data)).toEqual({
                route: { method, url },
                data: payload,
            });
        },
    );

    it.each<AccessModalContext>([
        { kind: 'permissions', organization, row, removing: false },
        { kind: 'users', organization, row, removing: true },
        { kind: 'roles', organization, row: null, removing: true },
    ])('rejects invalid action: $kind, removing $removing', (context) => {
        expect(resolveAccessAction(context)).toBeNull();
    });

    it('copies grants without mutating the record and starts without credentials', () => {
        const form = initialAccessForm(row, organization);
        form.role_ids.push(302);
        form.permission_ids.push(402);
        expect(row.roleIds).toEqual([301]);
        expect(row.permissionIds).toEqual([401]);
        expect(form.password).toBe('');
        expect(form.password_confirmation).toBe('');
        expect(initialAccessForm().organization_id).toBeNull();
    });
});

it('keeps required Owner permissions selected without changing ordinary roles', () => {
    expect(
        initialAccessForm(
            {
                id: 1,
                name: 'Owner',
                owner: true,
                protected: true,
                editable: true,
                permissionIds: [1],
                requiredPermissionIds: [1, 2],
            },
            organization,
        ).permission_ids,
    ).toEqual([1, 2]);
    expect(
        initialAccessForm(
            {
                id: 2,
                name: 'Reader',
                permissionIds: [1],
                requiredPermissionIds: [2],
            },
            organization,
        ).permission_ids,
    ).toEqual([1]);
});
