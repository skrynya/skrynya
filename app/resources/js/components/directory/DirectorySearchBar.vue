<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineProps<{ resultCount?: number }>();
const query = defineModel<string>({ required: true });
const emit = defineEmits<{ search: [] }>();

function reset() {
    query.value = '';
    emit('search');
}
</script>

<template>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <form
            class="flex flex-wrap items-center gap-2"
            @submit.prevent="emit('search')"
        >
            <div class="relative">
                <DynamicIcon
                    name="search"
                    class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                />
                <Input
                    v-model="query"
                    :aria-label="__('access.search')"
                    :placeholder="__('access.search')"
                    maxlength="100"
                    class="pl-9"
                />
            </div>
            <slot name="filters" />
            <Button type="submit" variant="outline">
                {{ __('access.search') }}
            </Button>
            <Button v-if="query" type="button" variant="ghost" @click="reset">
                {{ __('access.reset') }}
            </Button>
        </form>
        <slot name="actions" />
        <Badge
            v-if="resultCount !== undefined"
            variant="secondary"
            class="rounded-full tabular-nums"
        >
            {{ __('access.total') }}: {{ resultCount }}
        </Badge>
    </div>
</template>
