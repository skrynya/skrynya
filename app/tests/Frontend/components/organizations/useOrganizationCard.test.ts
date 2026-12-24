import { describe, expect, it } from 'vite-plus/test';
import { reactive } from 'vue';
import { useOrganizationCard } from '@/components/organizations/useOrganizationCard';
import type { OrganizationCopy, OrganizationRow } from '@/types/organizations';

describe('organization card presentation', () => {
    it('shares localized counts and hides locations when not authorized, without hiding zero', () => {
        const props = reactive({
            organization: {
                name: 'Name',
                displayName: 'Localized name',
                usersCount: 2,
                rolesCount: 1,
            } as OrganizationRow,
            copy: {
                users: 'Учасники',
                roles: 'Ролі',
                locations: 'Локації',
            } as OrganizationCopy,
            locationsCount: null as number | null,
        });
        const { avatar, counts } = useOrganizationCard(props);
        expect(avatar.value.name).toBe('Localized name');
        expect(counts.value.map(({ value }) => value)).toEqual([2, 1]);
        props.locationsCount = 0;
        expect(counts.value.map(({ label, value }) => [label, value])).toEqual([
            ['Учасники', 2],
            ['Ролі', 1],
            ['Локації', 0],
        ]);
        props.organization.rolesCount = 3;
        expect(counts.value[1]?.value).toBe(3);
    });
});
