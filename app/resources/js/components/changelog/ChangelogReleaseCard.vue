<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { ChangelogRelease } from '@/types/changelog';

const props = defineProps<{
    release: ChangelogRelease;
    locale: string;
    categories: string[];
    currentVersion: string | null;
}>();
const date = computed(() => {
    const parsed = new Date(props.release.date + 'T00:00:00Z');
    return Number.isNaN(parsed.getTime())
        ? props.release.date
        : new Intl.DateTimeFormat(props.locale, {
              day: 'numeric',
              month: 'long',
              year: 'numeric',
              timeZone: 'UTC',
          }).format(parsed);
});
const icons: Record<string, string> = {
    added: 'plus-circle',
    changed: 'refresh-cw',
    fixed: 'wrench',
};
const colors: Record<string, string> = {
    added: 'border-success/30 bg-success/10 text-success-text',
    changed: 'border-brand/30 bg-brand-tint/10 text-brand',
    fixed: 'border-warning/30 bg-warning/10 text-warning-text',
};
</script>
<template>
    <article
        class="relative grid gap-3 sm:grid-cols-[10rem_minmax(0,1fr)] sm:gap-5"
    >
        <div class="flex items-start gap-2 pt-1 text-sm text-muted-foreground">
            <DynamicIcon name="calendar-days" class="mt-0.5 size-4 shrink-0" />
            <time :datetime="release.date">{{ date }}</time>
        </div>
        <div
            class="min-w-0 space-y-5 rounded-xl border border-border bg-card p-4 sm:p-5"
        >
            <header class="flex flex-wrap items-center gap-2">
                <h2
                    class="font-mono text-xl font-bold break-all text-foreground"
                >
                    v{{ release.version }}
                </h2>
                <Badge
                    v-if="release.version === currentVersion"
                    variant="outline"
                    class="gap-1.5"
                    ><DynamicIcon name="check-circle" class="size-3.5" />{{
                        __('changelog.current_version')
                    }}</Badge
                >
            </header>
            <template v-for="category in categories" :key="category">
                <section
                    v-if="release.categories[category]?.length"
                    class="space-y-2.5"
                >
                    <Badge
                        variant="outline"
                        class="gap-1.5"
                        :class="colors[category]"
                        ><DynamicIcon
                            :name="icons[category] ?? 'tag'"
                            class="size-3.5"
                        />{{ __('changelog.' + category) }}</Badge
                    >
                    <ul
                        class="list-disc space-y-1.5 ps-5 text-sm leading-relaxed text-foreground"
                    >
                        <li
                            v-for="(note, idx) in release.categories[category]"
                            :key="idx"
                            class="break-words"
                        >
                            {{ note }}
                        </li>
                    </ul>
                </section>
            </template>
        </div>
    </article>
</template>
