<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';

const props = defineProps<{
    roles?: string[];
    showVerification: boolean;
    verified?: boolean;
}>();

const verificationLabel = computed(() =>
    props.verified ? __('access.verified') : __('access.unverified'),
);
</script>

<template>
    <div class="mt-2 flex flex-wrap items-center gap-2">
        <Badge
            v-if="showVerification"
            :variant="verified ? 'secondary' : 'outline'"
        >
            {{ verificationLabel }}
        </Badge>
        <Badge v-for="role in roles" :key="role" variant="outline">
            {{ role }}
        </Badge>
        <span v-if="!roles?.length" class="text-xs text-muted-foreground">
            {{ __('access.no_roles') }}
        </span>
    </div>
</template>
