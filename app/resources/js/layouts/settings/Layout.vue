<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import DirectoryNavigationLayout from '@/components/directory/DirectoryNavigationLayout.vue';
import { profileMenuLinks } from '@/components/workspace/profileMenuLinks';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const page = usePage();
const copy = computed(() => page.props.workspace?.copy);
const tabs = computed(() =>
    copy.value
        ? profileMenuLinks(
              copy.value,
              Boolean(page.props.auth.user.email_verified_at),
          ).map((item) => ({ ...item, href: item.href.url }))
        : [],
);
const { isCurrentOrParentUrl } = useCurrentUrl();
const active = computed(
    () => tabs.value.find(({ href }) => isCurrentOrParentUrl(href))?.key ?? '',
);
</script>

<template>
    <DirectoryNavigationLayout
        v-if="copy"
        :title="copy.settings_title"
        :description="copy.settings_description"
        :navigation-label="copy.settings"
        :navigation-heading="copy.settings"
        :tabs="tabs"
        :active="active"
    >
        <div class="min-w-0 md:max-w-[44rem]">
            <slot />
        </div>
    </DirectoryNavigationLayout>
    <slot v-else />
</template>
