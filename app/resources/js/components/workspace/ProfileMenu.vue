<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { DropdownMenu } from '@/components/ui/dropdown-menu';
import type { WorkspaceCopy } from '@/types/workspace';
import ProfileMenuTrigger from './ProfileMenuTrigger.vue';
import ProfileMenuContent from './ProfileMenuContent.vue';

defineProps<{ copy: WorkspaceCopy }>();
const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <DropdownMenu v-if="user">
        <ProfileMenuTrigger :user="user" :label="copy.account" />
        <ProfileMenuContent :user="user" :copy="copy" />
    </DropdownMenu>
</template>
