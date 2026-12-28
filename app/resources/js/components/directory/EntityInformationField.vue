<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import CountryFlag from '@/components/CountryFlag.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { filledColorStyle } from '@/composables/useWorkspaceAccent';

import type { EntityInformationFieldData } from '@/types/entity-pages';

defineProps<EntityInformationFieldData>();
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
                :fallback="icon"
                size="small"
            />
            <DynamicIcon v-else :name="icon" class="size-4 text-brand" />
        </span>
        <div class="min-w-0 flex-1">
            <dt class="text-muted-foreground">{{ label }}</dt>
            <dd class="mt-1 flex items-center gap-2 font-medium break-words">
                <CountryFlag v-if="flag" :code="flag" />
                <span
                    v-if="options?.length"
                    class="flex min-w-0 flex-wrap gap-1.5"
                >
                    <Badge
                        v-for="option in options"
                        :key="option.value"
                        variant="outline"
                        class="max-w-full gap-1.5 break-words whitespace-normal"
                        :style="
                            filledColorStyle(
                                option.color,
                                option.foregroundColor,
                            )
                        "
                    >
                        <DynamicIcon
                            v-if="option.icon"
                            :name="option.icon"
                            class="size-4 shrink-0"
                        />
                        <span class="min-w-0">{{ option.label }}</span>
                    </Badge>
                </span>
                <span v-else class="min-w-0">{{ value }}</span>
            </dd>
        </div>
    </div>
</template>
