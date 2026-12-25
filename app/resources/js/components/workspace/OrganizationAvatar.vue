<script setup lang="ts">
import type { WorkspaceOrganization } from '@/types/workspace';
import WorkspaceAvatar from './WorkspaceAvatar.vue';

defineProps<{ organization?: WorkspaceOrganization; large?: boolean }>();
</script>

<template>
    <WorkspaceAvatar
        :image="organization?.logo"
        :icon="organization?.icon"
        fallback="building-2"
        :large="large"
    />
</template>
