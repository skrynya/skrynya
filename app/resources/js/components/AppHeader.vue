<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import LanguagePicker from '@/components/LanguagePicker.vue';
import { SheetTrigger } from '@/components/ui/sheet';
import { useAppearance } from '@/composables/useAppearance';
import { update as updateLocale } from '@/routes/locale';
import type { BreadcrumbItem } from '@/types';
import type { WorkspaceCopy } from '@/types/workspace';
import HeaderAction from './workspace/HeaderAction.vue';
import ProfileMenu from './workspace/ProfileMenu.vue';

const props = defineProps<{
    breadcrumbs: BreadcrumbItem[];
    copy: WorkspaceCopy;
}>();
const page = usePage();
const changingLocale = ref(false);
const locale = computed({
    get: () => page.props.localization.locale,
    set: (value: string) => {
        if (value === page.props.localization.locale || changingLocale.value)
            return;
        changingLocale.value = true;
        router.post(
            updateLocale.url(),
            { locale: value },
            {
                preserveScroll: true,
                onFinish: () => {
                    changingLocale.value = false;
                },
            },
        );
    },
});
const { resolvedAppearance, updateAppearance } = useAppearance();
const planned = computed(() => [
    { icon: 'printer', label: props.copy.print },
    { icon: 'search', label: props.copy.search },
    { icon: 'bell', label: props.copy.notifications },
]);
</script>

<template>
    <header
        class="sticky top-0 z-30 shrink-0 border-b border-gray-200 bg-white/95 backdrop-blur-md dark:border-gray-700/60 dark:bg-gray-800/95"
    >
        <div
            class="flex h-16 min-w-0 items-center justify-between gap-2 px-4 sm:px-6 lg:px-8"
        >
            <div class="flex min-w-0 items-center gap-3">
                <SheetTrigger as-child>
                    <button
                        type="button"
                        :aria-label="copy.open_sidebar"
                        class="rounded p-1 text-gray-500 focus-visible:ring-2 focus-visible:ring-brand-tint lg:hidden"
                    >
                        <DynamicIcon name="menu" class="size-6" />
                    </button>
                </SheetTrigger>
                <Breadcrumbs
                    v-if="breadcrumbs.length"
                    :breadcrumbs="breadcrumbs"
                    class="hidden min-w-0 md:inline-flex"
                />
            </div>
            <div class="flex shrink-0 items-center gap-1 sm:gap-3">
                <HeaderAction
                    v-for="action in planned"
                    :key="action.icon"
                    :icon="action.icon"
                    :label="action.label + ' · ' + copy.coming_soon"
                    disabled
                    class="hidden sm:flex"
                />
                <HeaderAction
                    :icon="resolvedAppearance === 'dark' ? 'moon' : 'sun'"
                    :label="copy.theme"
                    @click="
                        updateAppearance(
                            resolvedAppearance === 'dark' ? 'light' : 'dark',
                        )
                    "
                />
                <LanguagePicker
                    v-model="locale"
                    :label="copy.language"
                    compact
                    :disabled="changingLocale"
                />
                <span
                    class="h-6 w-px bg-gray-200 dark:bg-gray-700/60"
                    aria-hidden="true"
                />
                <ProfileMenu :copy="copy" />
            </div>
        </div>
    </header>
</template>
