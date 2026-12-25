<script setup lang="ts">
import type { WorkspaceLocation } from '@/types/workspace';
import WorkspaceAvatar from './WorkspaceAvatar.vue';

defineProps<{ location?: WorkspaceLocation }>();
</script>

<template>
    <WorkspaceAvatar
        :image="location?.image"
        :icon="location?.icon"
        fallback="map-pin"
        cover
    />
</template>
