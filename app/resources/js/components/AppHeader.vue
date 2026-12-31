<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { organization as stickers } from '@/routes/stickers';
import { usePrintQueue } from '@/components/stickers/usePrintQueue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { SheetTrigger } from '@/components/ui/sheet';
import { useAppearance } from '@/composables/useAppearance';
import type { BreadcrumbItem } from '@/types';
import type { WorkspaceCopy } from '@/types/workspace';
import GlobalSearchDialog from '@/components/search/GlobalSearchDialog.vue';
import HeaderAction from './workspace/HeaderAction.vue';
import ProfileMenu from './workspace/ProfileMenu.vue';

const props = defineProps<{
    breadcrumbs: BreadcrumbItem[];
    copy: WorkspaceCopy;
}>();
const page = usePage();
const activeOrganizationId = computed(
    () => page.props.workspace?.activeOrganizationId,
);
const printQueue = usePrintQueue(activeOrganizationId);
const canPrint = computed(
    () => !!page.props.workspace?.canPrint && !!activeOrganizationId.value,
);
const { resolvedAppearance, updateAppearance } = useAppearance();
const planned = computed(() => [
    { icon: 'bell', label: props.copy.notifications },
]);
</script>

<template>
    <header
        class="sticky top-0 z-30 shrink-0 border-b border-gray-200 bg-card/95 backdrop-blur-md dark:border-gray-700/60"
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
            <div class="flex shrink-0 items-center gap-4 sm:gap-3">
                <Button
                    v-if="canPrint && activeOrganizationId"
                    as-child
                    variant="header"
                    size="icon-sm"
                    :aria-label="
                        printQueue.count.value
                            ? `${copy.print} (${printQueue.count.value})`
                            : copy.print
                    "
                    :title="copy.print"
                    class="relative"
                >
                    <Link :href="stickers.url(activeOrganizationId)">
                        <DynamicIcon name="printer" class="size-4" />
                        <span
                            v-if="printQueue.count.value"
                            aria-hidden="true"
                            class="absolute -top-0.5 -right-0.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] leading-none font-semibold text-primary-foreground tabular-nums ring-2 ring-card"
                            >{{ printQueue.count.value }}</span
                        >
                    </Link>
                </Button>
                <HeaderAction
                    v-else
                    icon="printer"
                    :label="copy.print"
                    disabled
                    class="hidden sm:flex"
                />
                <GlobalSearchDialog :label="copy.search" />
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
                <span
                    class="h-6 w-px bg-gray-200 dark:bg-gray-700/60"
                    aria-hidden="true"
                />
                <ProfileMenu :copy="copy" />
            </div>
        </div>
    </header>
</template>
