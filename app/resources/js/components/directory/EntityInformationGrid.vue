<script setup lang="ts">
import EntityInformationField from './EntityInformationField.vue';
import type { EntityInformationEntry } from '@/types/entity-pages';

defineProps<{ fields: EntityInformationEntry[] }>();
</script>

<template>
    <dl class="grid gap-4">
        <EntityInformationField
            v-for="field in fields"
            :key="field.key"
            :label="field.label"
            :value="field.value"
            :icon="field.icon"
            :flag="field.flag"
            :avatar="field.avatar"
            :options="field.options"
        />
    </dl>
</template>
