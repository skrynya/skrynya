<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { BundleDetail } from '@/types/items';

defineProps<{ bundle: BundleDetail }>();
</script>
<template>
    <div v-if="bundle.tracked && bundle.instances.length" class="space-y-2">
        <h3 class="text-sm font-semibold">
            {{ __('item.bundle_instances') }}
        </h3>
        <div
            v-for="instance in bundle.instances"
            :key="instance.id"
            class="rounded-lg border border-border p-3 text-sm"
        >
            <div class="flex items-center justify-between gap-2">
                <span class="font-medium">#{{ instance.id }}</span
                ><Badge variant="secondary">{{
                    instance.placed
                        ? __('item.serial_status.attached')
                        : __('item.serial_status.available')
                }}</Badge>
            </div>
            <div
                v-if="instance.serials.length"
                class="mt-2 flex flex-wrap gap-2"
            >
                <Badge
                    v-for="serial in instance.serials"
                    :key="serial.id"
                    variant="outline"
                    ><DynamicIcon name="hash" class="size-3.5" />{{
                        serial.serial_number
                    }}</Badge
                >
            </div>
        </div>
        <p
            v-if="bundle.has_more_instances"
            class="text-xs text-muted-foreground"
        >
            {{ __('item.bundle_more_instances') }}
        </p>
    </div>
</template>
