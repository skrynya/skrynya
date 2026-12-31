<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps<{ code: string }>();
const missing = ref(false);
watch(
    () => props.code,
    () => {
        missing.value = false;
    },
);
// Bundle assets from the dependency rather than copying SVGs to public/.
const flags = import.meta.glob<string>(
    '../../../node_modules/flagpack-core/svg/m/*.svg',
    { eager: true, query: '?url', import: 'default' },
);
const code = computed(() => {
    const normalized = props.code.trim().toUpperCase();
    return normalized === 'GB' || normalized === 'UK' ? 'GB-UKM' : normalized;
});
const devAssetOrigin = ref<string>();
onMounted(() => {
    if (!import.meta.env.DEV) return;
    const moduleUrl = new URL(import.meta.url);
    if (['http:', 'https:'].includes(moduleUrl.protocol)) {
        devAssetOrigin.value = moduleUrl.origin;
    }
});
const url = computed(() => {
    const asset =
        flags[`../../../node_modules/flagpack-core/svg/m/${code.value}.svg`];
    if (!asset || !import.meta.env.DEV || asset.startsWith('data:'))
        return asset;
    // A forwarded Docker Vite port may differ from the internal asset origin.
    if (!devAssetOrigin.value) return undefined;
    const resolved = new URL(asset, devAssetOrigin.value);
    return (
        devAssetOrigin.value +
        resolved.pathname +
        resolved.search +
        resolved.hash
    );
});
</script>

<template>
    <img
        v-if="url && !missing"
        :src="url"
        alt=""
        aria-hidden="true"
        class="h-[15px] w-5 shrink-0 rounded-xs border border-black/10 object-cover dark:border-white/10"
        width="20"
        height="15"
        loading="lazy"
        @error="missing = true"
    />
    <DynamicIcon
        name="flag"
        v-else
        aria-hidden="true"
        class="size-4 shrink-0 text-gray-400"
    />
</template>
