<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Input } from '@/components/ui/input';
import { __ } from '@/composables/useTranslation';
import type { AccessOption } from '@/types/access';
import AccessPickerGroup from './AccessPickerGroup.vue';
import { useAccessPicker } from './useAccessPicker';

const props = defineProps<{
    options: AccessOption[];
    grouped?: boolean;
    disabled?: boolean;
    id: string;
}>();
const chosen = defineModel<number[]>({ required: true });
const { search, groups, isOpen, setOpen, toggle, toggleGroup } =
    useAccessPicker(props, chosen);
</script>

<template>
    <div
        class="space-y-2 rounded-lg border border-gray-200 p-3 dark:border-gray-700"
    >
        <div class="relative">
            <DynamicIcon
                name="search"
                class="pointer-events-none absolute top-2.5 left-3 size-4 text-gray-400"
            />
            <Input
                v-model="search"
                type="search"
                :aria-label="__('access.search')"
                :placeholder="__('access.search')"
                class="pl-9"
            />
        </div>

        <div class="max-h-60 space-y-2 overflow-y-auto">
            <AccessPickerGroup
                v-for="group in groups"
                :key="group.key"
                :group="group"
                :picker-id="id"
                :grouped="grouped"
                :open="!group.key || isOpen(group.key)"
                :disabled="disabled"
                @update:open="setOpen(group.key, $event)"
                @toggle="toggle"
                @toggle-group="toggleGroup(group.key)"
            />
            <p v-if="!groups.length" class="p-2 text-sm text-muted-foreground">
                {{ __('access.empty') }}
            </p>
        </div>

        <p class="text-xs text-muted-foreground">
            {{ __('access.selected', { count: chosen.length }) }}
        </p>
    </div>
</template>
