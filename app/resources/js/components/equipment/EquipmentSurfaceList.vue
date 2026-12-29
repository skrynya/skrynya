<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import type { SpatialSurface } from '@/types/spatial';

defineProps<{ surfaces: SpatialSurface[] }>();
const emit = defineEmits<{ select: [key: string] }>();
</script>
<template>
    <div
        v-if="surfaces.length"
        class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3"
    >
        <Button
            v-for="entry in surfaces"
            :key="entry.key"
            variant="outline"
            class="min-w-0 justify-between"
            @click="emit('select', entry.key)"
        >
            <span class="flex min-w-0 items-center gap-2"
                ><DynamicIcon
                    :name="
                        entry.key === 'equipment' ? 'archive' : 'shelving-unit'
                    "
                    class="size-4 shrink-0"
                /><span class="truncate">{{ entry.label }}</span></span
            >
            <span class="shrink-0 text-xs text-muted-foreground">{{
                entry.objects.length
            }}</span>
        </Button>
    </div>
</template>
