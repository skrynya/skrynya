<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import OrganizationAvatar from '@/components/workspace/OrganizationAvatar.vue';
import OrganizationProfileActions from './OrganizationProfileActions.vue';
import { useOrganizationCard } from './useOrganizationCard';
import type {
    OrganizationCopy,
    OrganizationDetail,
} from '@/types/organizations';

const props = defineProps<{
    organization: OrganizationDetail;
    locationsCount: number | null;
    copy: OrganizationCopy;
    canEdit: boolean;
    isMember: boolean;
    isActive: boolean;
    switching: boolean;
}>();
defineEmits<{ edit: []; select: [id: number] }>();
const { avatar, counts } = useOrganizationCard(props);
</script>

<template>
    <section
        class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700/60 dark:bg-gray-800"
    >
        <header class="mb-5 flex flex-col items-center gap-2 text-center">
            <OrganizationAvatar :organization="avatar" large />
            <h2
                class="text-lg font-bold break-all text-gray-800 dark:text-gray-100"
            >
                {{ organization.displayName }}
            </h2>
            <span
                v-if="isActive"
                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:text-emerald-400"
                ><DynamicIcon name="check" class="size-3.5" />{{
                    copy.active
                }}</span
            >
            <span v-else-if="!isMember" class="text-xs text-gray-500">{{
                copy.not_member
            }}</span>
        </header>
        <dl class="mb-5 divide-y divide-gray-100 dark:divide-gray-700/60">
            <div
                v-for="count in counts"
                :key="count.icon"
                class="flex items-center justify-between gap-2 py-3 text-sm"
            >
                <dt
                    class="flex items-center gap-2 text-gray-500 dark:text-gray-400"
                >
                    <DynamicIcon :name="count.icon" class="size-4" />{{
                        count.label
                    }}
                </dt>
                <dd class="font-semibold text-gray-800 dark:text-gray-100">
                    {{ count.value }}
                </dd>
            </div>
        </dl>
        <OrganizationProfileActions
            :copy="copy"
            :can-edit="canEdit"
            :is-member="isMember"
            :is-active="isActive"
            :switching="switching"
            @select="$emit('select', organization.id)"
            @edit="$emit('edit')"
        />
    </section>
</template>
