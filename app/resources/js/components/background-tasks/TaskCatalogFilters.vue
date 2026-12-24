<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Input } from '@/components/ui/input';
import { __ } from '@/composables/useTranslation';
import TaskFilterTabs from './TaskFilterTabs.vue';

const props = defineProps<{ categories: string[] }>();
const category = defineModel<string>('category', { required: true });
const search = defineModel<string>('search', { required: true });
const options = computed(() =>
    props.categories.map((key) => {
        const translation =
            key === 'all'
                ? 'background_tasks.all'
                : 'background_tasks.categories.' + key;
        const label = __(translation);
        return { key, label: label === translation ? key : label };
    }),
);
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <TaskFilterTabs v-model="category" :options="options" />
        <div class="relative w-full sm:w-56">
            <DynamicIcon
                name="search"
                class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
            />
            <Input
                v-model="search"
                :placeholder="__('background_tasks.search')"
                :aria-label="__('background_tasks.search')"
                maxlength="100"
                class="h-9 pl-9 text-xs"
            />
        </div>
    </div>
</template>
