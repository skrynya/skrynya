<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { __, getCurrentLocale } from '@/composables/useTranslation';

defineProps<{ checkedAt: string }>();
const refreshing = ref(false);

function refresh() {
    router.reload({
        only: ['system'],
        onStart: () => {
            refreshing.value = true;
        },
        onFinish: () => {
            refreshing.value = false;
        },
    });
}

function formattedDate(date: string) {
    return new Intl.DateTimeFormat(getCurrentLocale(), {
        dateStyle: 'medium',
        timeStyle: 'medium',
    }).format(new Date(date));
}
</script>
<template>
    <div class="flex flex-wrap items-center gap-3">
        <p class="text-xs text-muted-foreground">
            {{ __('system_info.checked_at') }}:
            <time :datetime="checkedAt">{{ formattedDate(checkedAt) }}</time>
        </p>
        <Button
            variant="outline"
            size="sm"
            :disabled="refreshing"
            @click="refresh"
        >
            <Spinner v-if="refreshing" class="size-4" />
            <DynamicIcon v-else name="refresh-cw" class="size-4" />
            {{ __('system_info.refresh') }}
        </Button>
    </div>
</template>
