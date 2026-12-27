<script setup lang="ts">
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import InputField from '@/components/forms/InputField.vue';
import { __ } from '@/composables/useTranslation';

defineProps<{
    itemId: number;
    name: string;
    error?: string;
    disabled?: boolean;
}>();
const quantity = defineModel<string>({ required: true });
const emit = defineEmits<{ remove: [] }>();
</script>
<template>
    <div class="space-y-2 rounded-lg border border-border p-3">
        <div class="flex items-center justify-between gap-2">
            <span class="min-w-0 text-sm font-medium break-words">{{
                name
            }}</span>
            <Button
                variant="ghost-destructive"
                size="icon-sm"
                type="button"
                :aria-label="__('item.bundle_remove_component')"
                :disabled="disabled"
                @click="emit('remove')"
                ><DynamicIcon name="trash-2"
            /></Button>
        </div>
        <InputField
            :id="'component-quantity-' + itemId"
            v-model="quantity"
            :label="__('item.quantity')"
            type="number"
            min="0.0001"
            step="0.0001"
            required
            :error="error"
            :disabled="disabled"
        />
    </div>
</template>
