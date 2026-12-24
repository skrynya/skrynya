<script setup lang="ts">
import DirectoryNavigationLayout from '@/components/directory/DirectoryNavigationLayout.vue';
import type { DirectoryTab } from '@/components/directory/DirectoryNavigationLayout.vue';
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';

const props = defineProps<{ tabs: DirectoryTab[]; active: string }>();
const isUnit = (key: string) => key === 'units' || key === 'unit-types';
const navigation = computed(() => {
    const unitTab =
        props.tabs.find((tab) => tab.key === 'units') ??
        props.tabs.find((tab) => tab.key === 'unit-types');
    return props.tabs.flatMap((tab) => {
        if (!isUnit(tab.key)) return [tab];
        if (tab.key !== unitTab?.key) return [];
        return [
            {
                ...tab,
                key: 'measurements',
                label: __('system_settings.sections.units'),
                icon: 'ruler',
                count: props.tabs
                    .filter((item) => isUnit(item.key))
                    .reduce((total, item) => total + (item.count ?? 0), 0),
            },
        ];
    });
});
const activeNavigation = computed(() =>
    isUnit(props.active) ? 'measurements' : props.active,
);
</script>
<template>
    <DirectoryNavigationLayout
        :title="__('system_settings.title')"
        :description="__('system_settings.description')"
        :navigation-label="__('system_settings.title')"
        :tabs="navigation"
        :active="activeNavigation"
    >
        <slot />
    </DirectoryNavigationLayout>
</template>
