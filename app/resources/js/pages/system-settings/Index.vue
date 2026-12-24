<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { __ } from '@/composables/useTranslation';
import SystemSettingsLayout from '@/components/system-settings/SystemSettingsLayout.vue';
import type { DirectoryTab } from '@/components/directory/DirectoryNavigationLayout.vue';
import GlobalAccentSettings from '@/components/system-settings/GlobalAccentSettings.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { index } from '@/routes/system-settings';

defineProps<{ tabs: DirectoryTab[] }>();
const page = usePage();

defineOptions({
    layout: { breadcrumbs: [{ title: 'system_settings', href: index() }] },
});
</script>

<template>
    <Head :title="__('system_settings.title')" />
    <SystemSettingsLayout :tabs="tabs" active="appearance">
        <section class="max-w-3xl space-y-6">
            <h2
                class="flex items-center gap-3 text-xl font-bold text-card-foreground"
            >
                <DynamicIcon name="palette" class="size-5 text-brand" />
                {{ __('system_settings.appearance') }}
            </h2>
            <p
                class="flex items-start gap-3 rounded-lg border border-brand-tint/20 bg-brand-tint/5 p-4 text-sm text-muted-foreground"
            >
                <DynamicIcon
                    name="info"
                    class="mt-0.5 size-4 shrink-0 text-brand"
                />
                {{ __('system_settings.scope_notice') }}
            </p>
            <p
                v-if="!page.props.workspace?.accent.canEditGlobal"
                class="text-sm text-muted-foreground"
            >
                {{ __('system_settings.read_only') }}
            </p>
            <GlobalAccentSettings />
        </section>
    </SystemSettingsLayout>
</template>
