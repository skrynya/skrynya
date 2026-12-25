<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import PermissionGroupCard from './PermissionGroupCard.vue';
import { usePermissionGroups } from './usePermissionGroups';
import type { AccessRow } from '@/types/access';

const props = defineProps<{ rows: AccessRow[] }>();
const { groups, anyOpen, isOpen, setOpen, toggleAll } =
    usePermissionGroups(props);
</script>

<template>
    <div v-if="groups.length" class="@container">
        <div class="mb-4 flex justify-end sm:mb-3">
            <Button type="button" size="sm" variant="ghost" @click="toggleAll">
                <DynamicIcon
                    :name="anyOpen ? 'chevron-up' : 'chevron-down'"
                    class="size-4"
                />
                {{ __('access.' + (anyOpen ? 'collapse_all' : 'expand_all')) }}
            </Button>
        </div>
        <div
            class="grid items-start gap-6 sm:gap-3 @min-[400px]:grid-cols-2 @min-[570px]:grid-cols-3"
        >
            <PermissionGroupCard
                v-for="group in groups"
                :key="group.key"
                :group="group"
                :open="isOpen(group.key)"
                @update:open="setOpen(group.key, $event)"
            />
        </div>
    </div>
    <div
        v-else
        class="rounded-xl border border-dashed border-gray-300 bg-white p-12 text-center text-sm text-muted-foreground dark:border-gray-700 dark:bg-gray-800"
    >
        {{ __('access.empty') }}
    </div>
</template>
