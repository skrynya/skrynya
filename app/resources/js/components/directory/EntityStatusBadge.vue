<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';

defineProps<{ active: boolean; label?: string }>();
</script>

<template>
    <Badge
        :data-entity-status="active ? 'active' : 'inactive'"
        :variant="active ? 'secondary' : 'outline'"
        :class="
            active
                ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                : 'border-input bg-muted text-muted-foreground'
        "
        class="gap-1.5"
    >
        <DynamicIcon :name="active ? 'check' : 'ban'" class="size-3" />
        {{ label ?? __('common_ui.' + (active ? 'active' : 'inactive')) }}
    </Badge>
</template>
