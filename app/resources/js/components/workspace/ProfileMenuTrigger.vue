<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { getInitials } from '@/composables/useInitials';
import type { User } from '@/types/auth';

defineProps<{ user: User; label: string }>();
</script>

<template>
    <DropdownMenuTrigger as-child>
        <Button
            type="button"
            variant="ghost"
            size="auto"
            :aria-label="label"
            class="group flex min-w-0 items-center gap-2 rounded-full bg-transparent p-0 outline-none hover:bg-transparent focus-visible:ring-2 focus-visible:ring-brand-tint dark:hover:bg-transparent"
        >
            <Avatar
                class="bg-brand-tint/20 text-xs font-semibold text-brand group-hover:ring-2 group-hover:ring-brand-tint/30"
            >
                <AvatarImage
                    v-if="user.avatar"
                    :src="user.avatar"
                    alt=""
                    class="object-cover"
                />
                <AvatarFallback class="bg-transparent">{{
                    getInitials(user.name)
                }}</AvatarFallback>
            </Avatar>
            <span
                class="hidden max-w-36 truncate text-sm font-medium text-gray-600 md:block dark:text-gray-100"
            >
                {{ user.name }}
            </span>
            <DynamicIcon
                name="chevron-down"
                class="hidden size-3 text-gray-400 md:block"
            />
        </Button>
    </DropdownMenuTrigger>
</template>
