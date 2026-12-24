<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import type { RouteDefinition } from '@/wayfinder';

defineProps<{
    href: string | RouteDefinition<'get' | 'post'>;
    label: string;
    icon: string;
    destructive?: boolean;
}>();
defineEmits<{ navigate: [] }>();
</script>

<template>
    <DropdownMenuItem
        as-child
        :variant="destructive ? 'destructive' : 'default'"
    >
        <Link
            :href="href"
            :as="
                typeof href === 'string' || href.method === 'get'
                    ? 'a'
                    : 'button'
            "
            class="w-full cursor-pointer font-medium"
            @click="$emit('navigate')"
        >
            <DynamicIcon :name="icon" class="size-4" />
            {{ label }}
        </Link>
    </DropdownMenuItem>
</template>
