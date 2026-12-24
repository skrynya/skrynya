<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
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
            :title="title ? __(title) : undefined"
            :description="description ? __(description) : undefined"
        />
        <slot />
    </AuthWorkspace>
</template>
