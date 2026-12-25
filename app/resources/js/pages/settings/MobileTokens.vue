<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { __ } from '@/composables/useTranslation';
import Heading from '@/components/Heading.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import DirectoryPagination from '@/components/directory/DirectoryPagination.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import MobileTokenCard from '@/components/settings/MobileTokenCard.vue';
import { index, destroy } from '@/routes/mobile-tokens';
import type { DeleteConfirmation } from '@/types/delete-confirmation';
import type { MobileToken, MobileTokenPage } from '@/types/mobile-tokens';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Mobile devices', href: index() }] },
});
defineProps<{
    tokens: MobileTokenPage;
    deleteDialog: DeleteConfirmation | null;
}>();
const open = ref(false);
const selected = ref<MobileToken | null>(null);
function revoke(token: MobileToken) {
    selected.value = token;
    open.value = true;
}
</script>

<template>
    <Head :title="__('mobile_tokens.title')" />
    <h1 class="sr-only">{{ __('mobile_tokens.title') }}</h1>
    <section class="space-y-5">
        <Heading
            variant="small"
            :title="__('mobile_tokens.title')"
            :description="__('mobile_tokens.description')"
        />
        <div v-if="tokens.data.length" class="space-y-3">
            <MobileTokenCard
                v-for="token in tokens.data"
                :key="token.id"
                :token="token"
                @revoke="revoke(token)"
            />
        </div>
        <div
            v-else
            class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-border bg-card px-4 py-8 text-center text-sm text-muted-foreground"
        >
            <span
                class="flex size-12 items-center justify-center rounded-xl bg-brand-tint/15 text-brand"
                ><DynamicIcon name="smartphone" class="size-6"
            /></span>
            {{ __('mobile_tokens.empty') }}
        </div>
        <DirectoryPagination :page="tokens" />
        <DeleteConfirmationDialog
            v-if="selected && deleteDialog"
            v-model:open="open"
            :definition="deleteDialog"
            :name="selected.name"
            :url="destroy.url(selected.id)"
            :wide="false"
        />
    </section>
</template>
