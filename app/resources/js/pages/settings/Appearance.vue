<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Appearance settings',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="__('appearance.title')" />

    <h1 class="sr-only">{{ __('appearance.title') }}</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="__('appearance.title')"
            :description="__('appearance.description')"
        />
        <AppearanceTabs />
    </div>
</template>
