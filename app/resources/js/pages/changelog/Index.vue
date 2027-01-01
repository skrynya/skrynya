<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DirectoryLayout from '@/components/directory/DirectoryLayout.vue';
import DirectoryPagination from '@/components/directory/DirectoryPagination.vue';
import ChangelogCategoryFilter from '@/components/changelog/ChangelogCategoryFilter.vue';
import ChangelogReleaseCard from '@/components/changelog/ChangelogReleaseCard.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import { index } from '@/routes/changelog';
import type { ChangelogPage } from '@/types/changelog';

defineProps<ChangelogPage>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'changelog', href: index() }] },
});
</script>
<template>
    <Head :title="__('changelog.title')" />
    <DirectoryLayout
        :title="__('changelog.title')"
        :description="__('changelog.subtitle')"
    >
        <template #actions>
            <Badge variant="outline" class="gap-2 px-3 py-1.5">
                <DynamicIcon name="git-commit-horizontal" class="size-4" />
                <span v-if="currentVersion"
                    >{{ __('changelog.current_version') }}:
                    <span class="font-mono">v{{ currentVersion }}</span></span
                >
                <span v-else>{{ __('changelog.development') }}</span>
            </Badge>
        </template>
        <div class="mx-auto max-w-4xl space-y-5">
            <ChangelogCategoryFilter
                :categories="categories"
                :active="activeCategory"
            />
            <section
                v-if="state !== 'ready' || !releases.data.length"
                class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-border bg-card p-8 text-center"
            >
                <DynamicIcon
                    :name="state === 'unavailable' ? 'alert-circle' : 'history'"
                    class="size-10 text-muted-foreground"
                />
                <p
                    class="text-sm text-muted-foreground"
                    :role="state === 'unavailable' ? 'alert' : undefined"
                >
                    {{
                        __(
                            state === 'development'
                                ? 'changelog.not_released'
                                : state === 'unavailable'
                                  ? 'changelog.unavailable'
                                  : activeCategory === 'all'
                                    ? 'changelog.not_synced'
                                    : 'changelog.empty',
                        )
                    }}
                </p>
            </section>
            <div v-else class="space-y-5">
                <ChangelogReleaseCard
                    v-for="release in releases.data"
                    :key="release.id"
                    :release="release"
                    :locale="locale"
                    :categories="categories"
                    :current-version="currentVersion"
                />
                <DirectoryPagination :page="releases" preserve-scroll />
            </div>
        </div>
    </DirectoryLayout>
</template>
