<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import { operationPresentation } from '@/lib/accessPermissions';
import PermissionIconBadge from './PermissionIconBadge.vue';
import type { AccessRow } from '@/types/access';

const props = defineProps<{ permission: AccessRow }>();
const presentation = computed(() =>
    operationPresentation(props.permission.name, props.permission.presentation),
);
</script>

<template>
    <li class="flex items-start gap-3 px-3 py-3">
        <PermissionIconBadge
            :icon="presentation.icon"
            :tone="presentation.tone"
        />
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <p
                class="text-sm leading-snug font-semibold text-gray-800 dark:text-gray-100"
            >
                {{ presentation.label }}
            </p>
            <p
                class="font-mono text-[11px] leading-snug break-all text-muted-foreground"
            >
                {{ permission.name }}
            </p>
            <div class="flex max-w-full flex-wrap gap-1 pt-0.5">
                <Badge
                    v-for="role in permission.roles"
                    :key="role"
                    variant="outline"
                    class="max-w-full rounded-md px-2 py-0.5 text-[11px] break-all whitespace-normal"
                    >{{ role }}</Badge
                >
                <span
                    v-if="!permission.roles?.length"
                    class="text-xs text-muted-foreground"
                >
                    {{ __('access.no_roles') }}
                </span>
            </div>
        </div>
    </li>
</template>
