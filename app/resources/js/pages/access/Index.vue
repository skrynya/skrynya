<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import DirectoryNavigationLayout from '@/components/directory/DirectoryNavigationLayout.vue';
import AccessPanel from '@/components/access/AccessPanel.vue';
import { index as usersIndex } from '@/routes/users';
import { index as rolesIndex } from '@/routes/roles';
import { index as permissionsIndex } from '@/routes/permissions';
import type { AccessPanelProps } from '@/types/access';
const props = defineProps<AccessPanelProps>();
const routes = {
    users: usersIndex,
    roles: rolesIndex,
    permissions: permissionsIndex,
};
const tabs = computed(() =>
    [
        { key: 'users' as const, icon: 'users' },
        { key: 'roles' as const, icon: 'shield-check' },
        { key: 'permissions' as const, icon: 'key-round' },
    ]
        .filter(({ key }) => props.visibleKinds.includes(key))
        .map((tab) => ({
            ...tab,
            label: __('access.' + tab.key),
            href: routes[tab.key].url(),
            count: props.counts?.[tab.key],
        })),
);
</script>
<template>
    <Head :title="__('access.title')" />
    <DirectoryNavigationLayout
        :title="__('access.title')"
        :description="__('access.description')"
        :navigation-label="__('access.navigation')"
        :tabs="tabs"
        :active="kind"
    >
        <AccessPanel v-bind="props" :index-url="routes[kind].url()" />
    </DirectoryNavigationLayout>
</template>
