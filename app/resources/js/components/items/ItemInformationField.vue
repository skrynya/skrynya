<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import CountryFlag from '@/components/CountryFlag.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import type { ItemRow } from '@/types/items';

defineProps<{
    label: string;
    value: string | null | undefined;
    icon: string;
    flag?: string | null;
    avatar?: ItemRow['brandAvatar'];
}>();
</script>
<template>
    <div class="flex min-w-0 items-start gap-2.5 text-sm">
        <span class="flex size-6 shrink-0 items-center justify-center">
            <WorkspaceAvatar
                v-if="avatar"
                :image="avatar.image"
                :icon="avatar.icon"
                :color="avatar.color"
                color-mode="icon"
                fallback="award"
                size="small"
            />
            <DynamicIcon v-else :name="icon" class="size-4 text-brand" />
        </span>
        <div class="min-w-0 flex-1">
            <dt class="text-muted-foreground">{{ label }}</dt>
            <dd class="mt-1 flex items-center gap-2 font-medium break-words">
                <CountryFlag v-if="flag" :code="flag" />
                <span class="min-w-0">{{ value }}</span>
            </dd>
        </div>
    </div>
</template>
