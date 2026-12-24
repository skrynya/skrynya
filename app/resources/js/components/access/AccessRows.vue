<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import AccessRowCard from './AccessRowCard.vue';
import type { AccessKind, AccessRow } from '@/types/access';

defineProps<{ kind: AccessKind; rows: AccessRow[] }>();
defineEmits<{ edit: [row: AccessRow]; remove: [row: AccessRow] }>();
</script>

<template>
    <div
        v-if="rows.length"
        class="grid gap-4"
        :class="kind === 'roles' ? 'lg:grid-cols-2' : ''"
    >
        <AccessRowCard
            v-for="row in rows"
            :key="row.id"
            :kind="kind"
            :row="row"
            @edit="$emit('edit', $event)"
            @remove="$emit('remove', $event)"
        />
    </div>
    <div
        v-else
        class="rounded-xl border border-dashed border-gray-300 bg-white p-12 text-center text-sm text-muted-foreground dark:border-gray-700 dark:bg-gray-800"
    >
        {{ __('access.empty') }}
    </div>
</template>
