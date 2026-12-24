<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';

defineProps<{ permissionsCount: number; usersCount: number }>();
</script>

<template>
    <div class="mt-2 flex flex-wrap gap-2">
        <Badge variant="secondary">
            {{ __('access.permission_count', { count: permissionsCount }) }}
        </Badge>
        <Badge variant="secondary">
            {{ __('access.user_count', { count: usersCount }) }}
        </Badge>
    </div>
</template>
