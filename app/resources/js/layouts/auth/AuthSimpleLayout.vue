<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import AuthWorkspace from '@/layouts/auth/AuthWorkspace.vue';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <AuthWorkspace>
        <Heading
            v-if="title || description"
            variant="auth"
            :title="title"
            :description="description"
        />
        <slot />
    </AuthWorkspace>
</template>
