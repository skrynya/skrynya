<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { EntityHeroConfig } from '@/types/entity-pages';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import EntityHeroHeader from './EntityHeroHeader.vue';

defineProps<{
    title: string;
    backLabel: string;
    backHref: NonNullable<InertiaLinkProps['href']>;
    wide?: boolean;
    hero?: EntityHeroConfig;
}>();
</script>

<template>
    <div
        class="@container mx-auto w-full px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
        :class="wide ? 'max-w-[96rem]' : 'max-w-5xl'"
    >
        <EntityHeroHeader
            v-if="hero"
            :title="title"
            :back-label="backLabel"
            :back-href="backHref"
            v-bind="hero"
        >
            <slot name="header" />
            <template v-if="$slots.actions" #actions
                ><slot name="actions"
            /></template>
        </EntityHeroHeader>
        <div
            class="grid gap-x-6 gap-y-6"
            :class="
                $slots.sidebar
                    ? '@min-[54rem]:grid-cols-[minmax(0,1fr)_16rem] @min-[74rem]:grid-cols-[minmax(0,1fr)_20rem] @min-[74rem]:gap-x-10'
                    : ''
            "
        >
            <header v-if="!hero" class="min-w-0">
                <Button
                    as-child
                    variant="outline"
                    size="sm"
                    class="mb-6 bg-white dark:bg-gray-800"
                    ><Link :href="backHref"
                        ><DynamicIcon
                            name="chevron-left"
                            fallback="arrow-left"
                            class="size-4"
                        />{{ backLabel }}</Link
                    ></Button
                >
                <h1
                    class="text-2xl font-bold break-words text-gray-800 md:text-3xl dark:text-gray-100"
                >
                    {{ title }}
                </h1>
                <slot name="header" />
            </header>
            <aside
                v-if="$slots.sidebar"
                class="min-w-0 @min-[54rem]:col-start-2 @min-[54rem]:row-start-1"
                :class="!hero ? '@min-[54rem]:row-span-2' : ''"
            >
                <div class="@min-[54rem]:sticky @min-[54rem]:top-20">
                    <slot name="sidebar" />
                </div>
            </aside>
            <div
                class="flex min-w-0 flex-col gap-8 @min-[54rem]:col-start-1"
                :class="
                    hero && $slots.sidebar ? '@min-[54rem]:row-start-1' : ''
                "
            >
                <slot />
            </div>
        </div>
    </div>
</template>
