<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import type { OrganizationCopy } from '@/types/organizations';

defineProps<{
    copy: Pick<OrganizationCopy, 'switch' | 'active' | 'not_member'>;
    active: boolean;
    member: boolean;
    switching: boolean;
}>();

defineEmits<{ select: [] }>();
</script>

<template>
    <footer class="border-t border-gray-100 px-5 py-3 dark:border-gray-700/60">
        <Button
            v-if="member && !active"
            type="button"
            variant="outline"
            size="sm"
            :disabled="switching"
            class="w-full"
            @click="$emit('select')"
        >
            <DynamicIcon name="chevrons-up-down" class="size-4" />
            {{ copy.switch }}
        </Button>
        <div
            v-else
            class="flex h-8 items-center justify-center gap-1.5 text-xs font-medium"
            :class="
                active
                    ? 'text-emerald-600 dark:text-emerald-400'
                    : 'text-gray-500 dark:text-gray-400'
            "
        >
            <DynamicIcon v-if="active" name="check" class="size-4" />
            {{ active ? copy.active : copy.not_member }}
        </div>
    </footer>
</template>
