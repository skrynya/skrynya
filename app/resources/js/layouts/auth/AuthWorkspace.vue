<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { home } from '@/routes';

withDefaults(
    defineProps<{
        wide?: boolean;
        setup?: boolean;
    }>(),
    { wide: false, setup: false },
);
</script>

<template>
    <main
        class="theme-auth relative min-h-dvh bg-background text-foreground md:grid md:grid-cols-2"
    >
        <div class="flex min-w-0 flex-col">
            <header
                class="flex min-h-16 items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8"
            >
                <component
                    :is="setup ? 'span' : Link"
                    v-bind="setup ? {} : { href: home() }"
                    class="block w-40 max-w-full shrink-0"
                >
                    <img
                        src="/skrynya-logo.svg"
                        width="610"
                        height="139"
                        alt="skryny4"
                        class="block h-auto w-full dark:hidden"
                    />
                    <img
                        src="/skrynya-logo-dark.svg"
                        width="610"
                        height="139"
                        alt="skryny4"
                        class="hidden h-auto w-full dark:block"
                    />
                </component>
                <slot name="header" />
            </header>
            <div
                class="mx-auto flex w-full flex-col px-6 py-8"
                :class="
                    wide
                        ? 'max-w-lg md:pt-[clamp(2rem,6vh,5rem)]'
                        : 'my-auto max-w-sm px-4'
                "
            >
                <slot />
            </div>
        </div>
        <div class="relative hidden bg-muted md:block" aria-hidden="true">
            <img
                src="/images/auth-image.jpg"
                class="absolute inset-0 h-full w-full object-cover object-center"
                width="760"
                height="1024"
                alt=""
                fetchpriority="high"
            />
        </div>
    </main>
</template>
