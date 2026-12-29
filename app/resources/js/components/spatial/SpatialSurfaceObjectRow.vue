<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { SpatialObject } from '@/types/spatial';

const props = defineProps<{
    entry: SpatialObject;
    selected: boolean;
    canEdit?: boolean;
    busy?: boolean;
}>();
const emit = defineEmits<{
    select: [key: string];
    toggle: [key: string, included: boolean];
}>();
const icons: Record<SpatialObject['kind'], string> = {
    container: 'box',
    equipment: 'archive',
    item: 'package',
};
const action = computed(() =>
    __(
        props.entry.included
            ? 'equipment.layout_remove_object'
            : 'equipment.layout_add_object',
    ),
);
</script>

<template>
    <div
        class="flex items-center gap-2 rounded-lg border p-2"
        :class="selected ? 'border-brand bg-brand-tint/10' : ''"
    >
        <button
            type="button"
            class="flex min-w-0 flex-1 items-center gap-3 text-left text-sm"
            :disabled="!entry.included"
            @click="emit('select', entry.key)"
        >
            <img
                v-if="entry.image"
                :src="entry.image"
                alt=""
                class="size-10 rounded object-contain"
            />
            <DynamicIcon
                v-else
                :name="icons[entry.kind]"
                class="size-6 text-brand"
            />
            <span class="min-w-0 flex-1 break-words">
                {{ entry.name }}
                <span
                    v-if="entry.serial"
                    class="block text-xs text-muted-foreground"
                >
                    {{ entry.serial }}
                </span>
                <span
                    v-if="entry.bundleInstanceId"
                    class="block text-xs text-muted-foreground"
                >
                    {{ __('item.bundle_instance') }} #{{
                        entry.bundleInstanceId
                    }}
                </span>
            </span>
            <span class="text-xs text-muted-foreground"
                >× {{ Number(entry.quantity) }}</span
            >
        </button>
        <Button
            v-if="canEdit && entry.editable"
            size="icon"
            variant="outline"
            :disabled="busy"
            :aria-label="action + ': ' + entry.name"
            :title="action"
            @click="emit('toggle', entry.key, !entry.included)"
        >
            <DynamicIcon :name="entry.included ? 'minus' : 'plus'" />
        </Button>
    </div>
</template>
