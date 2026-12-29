<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { SpatialSurface } from '@/types/spatial';

defineProps<{ surface: SpatialSurface; selected: string | null }>();
const emit = defineEmits<{ select: [key: string] }>();
</script>
<template>
    <section class="space-y-2">
        <h3 class="text-sm font-semibold">
            {{ __('equipment.contents') }} · {{ surface.label }}
        </h3>
        <p v-if="!surface.objects.length" class="text-sm text-muted-foreground">
            {{ __('equipment.no_contents') }}
        </p>
        <button
            v-for="entry in surface.objects"
            :key="entry.key"
            type="button"
            class="flex w-full items-center gap-3 rounded-lg border p-2 text-left text-sm"
            :class="
                selected === entry.key ? 'border-brand bg-brand-tint/10' : ''
            "
            @click="emit('select', entry.key)"
        >
            <img
                v-if="entry.image"
                :src="entry.image"
                alt=""
                class="size-10 rounded object-contain"
            /><DynamicIcon
                v-else
                :name="entry.kind === 'container' ? 'box' : 'package'"
                class="size-6 text-brand"
            />
            <span class="min-w-0 flex-1 break-words"
                >{{ entry.name
                }}<span
                    v-if="entry.serial"
                    class="block text-xs text-muted-foreground"
                    >{{ entry.serial }}</span
                ><span
                    v-if="entry.bundleInstanceId"
                    class="block text-xs text-muted-foreground"
                    >{{ __('item.bundle_instance') }} #{{
                        entry.bundleInstanceId
                    }}</span
                ></span
            ><span class="text-xs text-muted-foreground"
                >× {{ Number(entry.quantity) }}</span
            >
        </button>
    </section>
</template>
