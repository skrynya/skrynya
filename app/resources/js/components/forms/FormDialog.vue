<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogFooter } from '@/components/ui/dialog';
import DialogHeading from '@/components/ui/dialog/DialogHeading.vue';

withDefaults(
    defineProps<{
        title: string;
        description: string;
        icon: string;
        cancelLabel: string;
        submitLabel: string;
        actionIcon?: string;
        busy?: boolean;
        submitDisabled?: boolean;
        submitTestId?: string;
        destructive?: boolean;
        wide?: boolean;
    }>(),
    {
        actionIcon: 'check',
        busy: false,
        submitDisabled: false,
        destructive: false,
        wide: false,
    },
);
const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{ submit: [] }>();
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="flex flex-col gap-0 overflow-hidden p-0"
            :class="wide ? 'sm:max-w-xl' : 'sm:max-w-lg'"
            :close-disabled="busy"
            prevent-outside
        >
            <div
                class="shrink-0 border-b border-border px-4 pt-5 pb-4 sm:px-6 sm:pt-6"
            >
                <DialogHeading
                    :title="title"
                    :description="description"
                    :icon="icon"
                    :destructive="destructive"
                />
            </div>
            <form
                class="flex min-h-0 flex-1 flex-col"
                @submit.prevent="emit('submit')"
            >
                <div
                    class="flex min-h-0 flex-1 flex-col gap-5 overflow-y-auto px-4 py-5 sm:px-6"
                >
                    <slot />
                </div>
                <DialogFooter
                    class="shrink-0 border-t border-border bg-gray-50 px-4 py-4 sm:px-6 dark:bg-gray-900/40"
                    :show-esc-hint="!busy"
                >
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="busy"
                        @click="open = false"
                    >
                        {{ cancelLabel }}
                    </Button>
                    <Button
                        type="submit"
                        :data-test="submitTestId"
                        :variant="destructive ? 'destructive' : 'default'"
                        :disabled="busy || submitDisabled"
                    >
                        <DynamicIcon
                            :name="busy ? 'loader-2' : actionIcon"
                            :class="{ 'animate-spin': busy }"
                            class="size-4"
                        />
                        {{ submitLabel }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
