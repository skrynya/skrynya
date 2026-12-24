<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { WorkspaceOrganization } from '@/types/workspace';

defineProps<{ organization?: WorkspaceOrganization; large?: boolean }>();
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center overflow-hidden rounded-lg bg-brand-tint/10 text-brand dark:bg-brand-tint/15"
        :class="large ? 'size-16' : 'size-9'"
    >
        <img
            v-if="organization?.logo"
            :src="organization.logo"
            alt=""
            class="size-full object-contain"
        />
        <DynamicIcon
            v-else
            :name="organization?.icon"
            fallback="building-2"
            :class="large ? 'size-8' : 'size-5'"
        />
    </span>
</template>
