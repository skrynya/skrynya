import { computed } from 'vue';
import type { OrganizationCopy, OrganizationRow } from '@/types/organizations';

type CardProps = {
    organization: OrganizationRow;
    copy: OrganizationCopy;
    locationsCount?: number | null;
};

export function useOrganizationCard(props: CardProps) {
    const avatar = computed(() => ({
        ...props.organization,
        name: props.organization.displayName,
    }));

    const counts = computed(() => [
        {
            icon: 'users',
            label: props.copy.users,
            value: props.organization.usersCount,
        },
        {
            icon: 'shield-check',
            label: props.copy.roles,
            value: props.organization.rolesCount,
        },
        ...(props.locationsCount == null
            ? []
            : [
                  {
                      icon: 'map-pin',
                      label: props.copy.locations,
                      value: props.locationsCount,
                  },
              ]),
    ]);

    return { avatar, counts };
}
