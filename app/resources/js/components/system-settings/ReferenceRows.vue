<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import type { ReferenceRow } from '@/types/system-settings';
import ReferenceCard from './ReferenceCard.vue';

defineProps<{
    rows: ReferenceRow[];
    icons: boolean;
    canEdit: boolean;
    canDelete: boolean;
}>();
defineEmits<{ edit: [row: ReferenceRow]; remove: [row: ReferenceRow] }>();
</script>

<template>
    <div v-if="rows.length" class="@container">
        <div
            class="grid gap-3 @min-[30rem]:grid-cols-2"
            :class="icons ? 'grid-cols-2 @min-[36rem]:grid-cols-4' : ''"
        >
            <ReferenceCard
                v-for="row in rows"
                :key="row.id"
                :row="row"
                :icons="icons"
                :can-edit="canEdit"
                :can-delete="canDelete"
                @edit="$emit('edit', row)"
                @remove="$emit('remove', row)"
            />
        </div>
    </div>
    <div
        v-else
        class="rounded-xl border border-dashed border-border bg-muted/20 p-12 text-center text-sm text-muted-foreground"
    >
        {{ __('system_settings.empty') }}
    </div>
</template>
