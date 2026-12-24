<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { show } from '@/routes/organizations';
import { dashboard } from '@/routes';
import OrganizationAvatar from '@/components/workspace/OrganizationAvatar.vue';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Dashboard', href: dashboard() }] },
});
const page = usePage();
const workspace = computed(() => page.props.workspace);
const organization = computed(() =>
    workspace.value?.organizations.find(
        ({ id }) => id === workspace.value?.activeOrganizationId,
    ),
);
</script>

<template>
    <template v-if="workspace">
        <Head :title="workspace.copy.dashboard_title" />
        <div class="max-w-9xl mx-auto w-full px-4 py-8 sm:px-6 lg:px-8">
            <h1
                class="text-2xl font-bold tracking-tight text-gray-800 md:text-3xl dark:text-gray-100"
            >
                {{ workspace.copy.dashboard_title }}
            </h1>
            <div
                class="mt-6 flex items-center gap-4 rounded-xl border border-border bg-card p-5 shadow-xs"
            >
                <OrganizationAvatar :organization="organization" />
                <div class="min-w-0">
                    <h2
                        class="truncate text-lg font-semibold text-card-foreground"
                    >
                        <Link
                            v-if="
                                organization &&
                                workspace.canViewActiveOrganization
                            "
                            :href="show(organization.id)"
                            class="hover:text-brand hover:underline"
                            >{{ organization.name }}</Link
                        >
                        <template v-else>{{
                            organization?.name ?? workspace.copy.no_organization
                        }}</template>
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{ workspace.copy.dashboard_description }}
                    </p>
                </div>
            </div>
        </div>
    </template>
</template>
