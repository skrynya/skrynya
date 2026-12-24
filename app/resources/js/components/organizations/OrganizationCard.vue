<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { show } from '@/routes/organizations';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import OrganizationAvatar from '@/components/workspace/OrganizationAvatar.vue';
import OrganizationCardFooter from './OrganizationCardFooter.vue';
import { useOrganizationCard } from './useOrganizationCard';
import type { OrganizationCopy, OrganizationRow } from '@/types/organizations';

const props = defineProps<{
    organization: OrganizationRow;
    copy: OrganizationCopy;
    canEdit: boolean;
    active: boolean;
    member: boolean;
    switching: boolean;
}>();

defineEmits<{
    edit: [organization: OrganizationRow];
    select: [id: number];
}>();

const { avatar, counts } = useOrganizationCard(props);
</script>

<template>
    <article
        class="flex min-w-0 flex-col rounded-xl border border-gray-200 bg-white shadow-xs dark:border-gray-700/60 dark:bg-gray-800"
    >
        <div class="flex flex-1 flex-col gap-3 p-5">
            <header class="flex items-start gap-3">
                <OrganizationAvatar :organization="avatar" />
                <h2
                    class="min-w-0 flex-1 text-base font-semibold break-words text-gray-800 dark:text-gray-100"
                >
                    <Link
                        :href="show(organization.id)"
                        class="hover:text-brand hover:underline"
                    >
                        {{ organization.displayName }}
                    </Link>
                </h2>
                <Button
                    v-if="canEdit"
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="copy.edit + ': ' + organization.displayName"
                    :title="copy.edit"
                    @click="$emit('edit', organization)"
                >
                    <DynamicIcon
                        name="pencil"
                        fallback="settings"
                        class="size-4"
                    />
                </Button>
            </header>
            <p
                v-if="organization.description"
                class="line-clamp-3 text-sm text-gray-500 dark:text-gray-400"
            >
                {{ organization.description }}
            </p>
            <div
                class="mt-auto flex flex-wrap gap-4 pt-2 text-sm text-gray-500 dark:text-gray-400"
            >
                <span
                    v-for="count in counts"
                    :key="count.icon"
                    class="inline-flex items-center gap-1.5"
                >
                    <DynamicIcon :name="count.icon" class="size-4" />
                    {{ count.label }}:
                    <strong
                        class="font-semibold text-gray-800 dark:text-gray-100"
                        >{{ count.value }}</strong
                    >
                </span>
            </div>
        </div>
        <OrganizationCardFooter
            :copy="copy"
            :active="active"
            :member="member"
            :switching="switching"
            @select="$emit('select', organization.id)"
        />
    </article>
</template>
