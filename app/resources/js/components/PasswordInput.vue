<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import DynamicIcon from '@/components/DynamicIcon.vue';

import { ref, useTemplateRef } from 'vue';
import type { HTMLAttributes } from 'vue';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

defineOptions({ inheritAttrs: false });

const props = defineProps<{
    class?: HTMLAttributes['class'];
    autofocus?: boolean;
    showLabel?: string;
    hideLabel?: string;
}>();

const showPassword = ref(false);
const inputRef = useTemplateRef('inputRef');

defineExpose({
    $el: inputRef,
    focus: () => inputRef.value?.$el?.focus(),
});
</script>

<template>
    <div class="relative">
        <Input
            v-focus="props.autofocus"
            ref="inputRef"
            :type="showPassword ? 'text' : 'password'"
            autocapitalize="none"
            autocorrect="off"
            :spellcheck="false"
            :class="cn('pr-10', props.class)"
            v-bind="$attrs"
        />
        <button
            type="button"
            @click="showPassword = !showPassword"
            :class="
                cn(
                    'absolute inset-y-0 right-0 flex items-center rounded-r-md px-3 text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:outline-none',
                )
            "
            :aria-label="
                showPassword
                    ? (props.hideLabel ?? __('common_ui.hide_password'))
                    : (props.showLabel ?? __('common_ui.show_password'))
            "
            :tabindex="-1"
        >
            <DynamicIcon name="eye-off" v-if="showPassword" class="size-4" />
            <DynamicIcon name="eye" v-else class="size-4" />
        </button>
    </div>
</template>
