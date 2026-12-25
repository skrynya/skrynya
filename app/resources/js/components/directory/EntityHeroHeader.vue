<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import type { AvatarColorMode } from '@/types/ui';
import type { BreadcrumbItem } from '@/types/navigation';
import DynamicIcon from '@/components/DynamicIcon.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import { Button } from '@/components/ui/button';

const props = withDefaults(
    defineProps<{
        title: string;
        backLabel: string;
        backHref: NonNullable<InertiaLinkProps['href']>;
        cover?: string | null;
        image?: string | null;
        icon?: string | null;
        color?: string | null;
        colorMode?: AvatarColorMode;
        fallback: string;
        avatarCover?: boolean;
        active?: boolean;
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    { active: undefined },
);

const coverFailed = ref(false);
const hasCover = computed(() => !!props.cover && !coverFailed.value);
const trail = computed(
    () =>
        props.breadcrumbs ?? [
            { title: props.backLabel, href: props.backHref },
            { title: props.title, href: props.backHref },
        ],
);
watch(
    () => props.cover,
    () => {
        coverFailed.value = false;
    },
);
</script>

<template>
    <header
        class="entity-state-surface mb-6 overflow-hidden rounded-2xl border shadow-xs"
        :data-entity-active="active"
        :class="{
            'bg-linear-to-br from-card via-card to-brand-tint/10':
                !hasCover && active !== false,
        }"
    >
        <div
            v-if="hasCover"
            class="relative isolate h-40 overflow-hidden bg-linear-to-br from-brand-tint/30 via-brand-tint/10 to-muted sm:h-56 lg:h-64"
        >
            <img
                :key="cover"
                v-if="cover"
                :src="cover"
                alt=""
                class="entity-state-media absolute inset-0 size-full object-cover object-center"
                @error="coverFailed = true"
            />
            <Button
                as-child
                variant="outline"
                size="sm"
                class="absolute top-4 left-4 max-w-[calc(100%-2rem)] bg-card/95 shadow-sm backdrop-blur-sm sm:top-6 sm:left-6"
            >
                <Link :href="backHref">
                    <DynamicIcon
                        name="chevron-left"
                        fallback="arrow-left"
                        class="size-4"
                    />
                    <span class="truncate">{{ backLabel }}</span>
                </Link>
            </Button>
        </div>
        <div
            class="relative flex flex-col items-center gap-4 px-4 text-center sm:flex-row sm:gap-5 sm:px-6 sm:text-left"
            :class="hasCover ? 'pb-5 sm:items-end' : 'py-5 sm:items-center'"
        >
            <div
                class="entity-state-media shrink-0 rounded-2xl p-1"
                :class="[
                    colorMode === 'icon' && !image && !hasCover
                        ? ''
                        : 'bg-card shadow-sm',
                    hasCover ? '-mt-12 sm:-mt-14 sm:self-start' : '',
                ]"
            >
                <WorkspaceAvatar
                    :image="image"
                    :icon="icon"
                    :color="color"
                    :color-mode="colorMode"
                    :fallback="fallback"
                    :size="hasCover ? 'hero' : 'large'"
                    :cover="avatarCover !== false"
                />
            </div>
            <div
                class="min-w-0 flex-1 space-y-2"
                :class="{ 'sm:pt-4': hasCover }"
            >
                <h1
                    class="text-2xl font-bold tracking-tight break-words text-card-foreground sm:text-3xl"
                >
                    {{ title }}
                </h1>
                <Breadcrumbs
                    :breadcrumbs="trail"
                    class="flex justify-center sm:justify-start"
                />
                <slot />
            </div>
            <div
                v-if="$slots.actions"
                class="flex max-w-full flex-wrap items-center justify-center gap-2 sm:justify-end"
            >
                <slot name="actions" />
            </div>
        </div>
    </header>
</template>
