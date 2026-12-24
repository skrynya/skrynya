<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import DynamicIcon from '@/components/DynamicIcon.vue';

const page = usePage();
const copy = computed(() => page.props.workspace?.copy);
const sidebarNavItems = computed(() =>
    copy.value
        ? [
              {
                  title: copy.value.profile,
                  icon: 'user-round',
                  href: editProfile(),
              },
              ...(page.props.auth.user.email_verified_at
                  ? [
                        {
                            title: copy.value.security,
                            icon: 'key-round',
                            href: editSecurity(),
                        },
                        {
                            title: copy.value.appearance,
                            icon: 'palette',
                            href: editAppearance(),
                        },
                    ]
                  : []),
          ]
        : [],
);
const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="mx-auto w-full max-w-[96rem] px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <div class="mb-6 sm:mb-8">
            <h1
                class="text-2xl font-bold text-gray-800 md:text-3xl dark:text-gray-100"
            >
                {{ copy?.settings_title }}
            </h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                {{ copy?.settings_description }}
            </p>
        </div>
        <div
            class="mb-8 overflow-hidden rounded-xl bg-white shadow-sm dark:bg-gray-800"
        >
            <div class="flex flex-col md:flex-row">
                <aside
                    class="shrink-0 border-b border-gray-200 bg-gray-50/50 md:w-64 md:border-r md:border-b-0 md:bg-transparent dark:border-gray-700/60 dark:bg-gray-800/50 md:dark:bg-transparent"
                >
                    <div class="p-2.5 sm:p-4">
                        <div
                            class="mb-3 hidden px-3 text-xs font-semibold text-gray-400 uppercase md:block dark:text-gray-500"
                        >
                            {{ copy?.settings }}
                        </div>
                        <nav
                            class="flex [scrollbar-width:none] items-center gap-1.5 overflow-x-auto py-0.5 md:flex-col md:items-stretch"
                            :aria-label="copy?.settings"
                        >
                            <Link
                                v-for="item in sidebarNavItems"
                                :key="toUrl(item.href)"
                                :href="item.href"
                                class="inline-flex shrink-0 items-center rounded-lg px-3.5 py-2 text-sm font-medium whitespace-nowrap transition"
                                :class="
                                    isCurrentOrParentUrl(item.href)
                                        ? 'bg-brand-tint/10 font-semibold text-brand dark:bg-brand-tint/20'
                                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-gray-200'
                                "
                                :aria-current="
                                    isCurrentOrParentUrl(item.href)
                                        ? 'page'
                                        : undefined
                                "
                            >
                                <DynamicIcon
                                    :name="item.icon"
                                    class="mr-2 size-4 shrink-0"
                                />
                                <span>{{ item.title }}</span>
                            </Link>
                        </nav>
                    </div>
                </aside>
                <div class="min-w-0 grow p-4 sm:p-6 md:max-w-3xl md:p-8">
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
