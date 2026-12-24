<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import DirectoryLayout from '@/components/directory/DirectoryLayout.vue';
import OrganizationCard from '@/components/organizations/OrganizationCard.vue';
import OrganizationModal from '@/components/organizations/OrganizationModal.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/organizations';
import { useOrganizationSwitch } from '@/composables/useOrganizationSwitch';
import type { FormSchemas } from '@/types/form-schema';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import type {
    OrganizationCopy,
    OrganizationPage,
    OrganizationRow,
} from '@/types/organizations';

const props = defineProps<{
    organizations: OrganizationPage;
    filters: { search: string };
    canCreate: boolean;
    canEdit: boolean;
    copy: OrganizationCopy;
    iconCopy: IconPickerCopy;
    formSchemas: FormSchemas;
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'organizations', href: index() }] },
});
const page = usePage();
const search = ref(props.filters.search);
watch(
    () => props.filters.search,
    (value) => {
        search.value = value;
    },
);
const open = ref(false);
const selected = ref<OrganizationRow | null>(null);
const busy = ref(false);
const { switching, switchTo } = useOrganizationSwitch();
const memberIds = computed(
    () =>
        new Set(page.props.workspace?.organizations.map(({ id }) => id) ?? []),
);

function edit(organization: OrganizationRow | null) {
    selected.value = organization;
    open.value = true;
}
function applySearch() {
    router.get(
        index.url(),
        { search: search.value || undefined },
        {
            preserveState: true,
            replace: true,
            onStart: () => {
                busy.value = true;
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="copy.title" />
    <DirectoryLayout :title="copy.title" :description="copy.description">
        <template #actions
            ><Button
                v-if="canCreate"
                type="button"
                size="lg"
                @click="edit(null)"
                ><DynamicIcon
                    name="plus"
                    fallback="building-2"
                    class="size-4"
                />{{ copy.add }}</Button
            ></template
        >
        <template #toolbar>
            <form
                class="flex w-full flex-wrap items-center gap-2 sm:w-auto"
                @submit.prevent="applySearch"
            >
                <div class="relative min-w-48 flex-1 sm:w-64">
                    <DynamicIcon
                        name="search"
                        class="pointer-events-none absolute top-2.5 left-3 size-4 text-gray-400"
                    />
                    <Input
                        v-model="search"
                        :placeholder="copy.search"
                        :aria-label="copy.search"
                        maxlength="100"
                        class="bg-white pl-9 dark:bg-gray-800"
                    />
                </div>
                <Button type="submit" variant="outline" :disabled="busy">{{
                    copy.search_button
                }}</Button>
                <Button
                    v-if="search"
                    variant="ghost"
                    type="button"
                    @click="
                        search = '';
                        applySearch();
                    "
                    >{{ copy.reset }}</Button
                >
            </form>
            <span class="text-sm text-gray-500 dark:text-gray-400"
                >{{ copy.title }}: {{ organizations.total }}</span
            >
        </template>
        <div
            v-if="organizations.data.length"
            class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3"
        >
            <OrganizationCard
                v-for="organization in organizations.data"
                :key="organization.id"
                :organization="organization"
                :copy="copy"
                :can-edit="canEdit"
                :active="
                    organization.id ===
                    page.props.workspace?.activeOrganizationId
                "
                :member="memberIds.has(organization.id)"
                :switching="switching"
                @edit="edit"
                @select="switchTo"
            />
        </div>
        <div
            v-else
            class="rounded-xl border border-dashed border-gray-300 bg-white p-12 text-center dark:border-gray-700 dark:bg-gray-800"
        >
            <DynamicIcon
                name="building-2"
                class="mx-auto mb-3 size-10 text-gray-400"
            />
            <p class="font-medium text-gray-700 dark:text-gray-200">
                {{ copy.empty }}
            </p>
        </div>
        <template #pagination>
            <div
                v-if="organizations.last_page > 1"
                class="flex items-center justify-between gap-3"
            >
                <Button
                    v-if="organizations.prev_page_url"
                    as-child
                    variant="outline"
                    ><Link :href="organizations.prev_page_url">{{
                        copy.previous
                    }}</Link></Button
                >
                <Button v-else disabled variant="outline">{{
                    copy.previous
                }}</Button>
                <span class="text-sm text-gray-500"
                    >{{ copy.page }} {{ organizations.current_page }} /
                    {{ organizations.last_page }}</span
                >
                <Button
                    v-if="organizations.next_page_url"
                    as-child
                    variant="outline"
                    ><Link :href="organizations.next_page_url">{{
                        copy.next
                    }}</Link></Button
                >
                <Button v-else disabled variant="outline">{{
                    copy.next
                }}</Button>
            </div>
        </template>
    </DirectoryLayout>
    <OrganizationModal
        v-if="canCreate || canEdit"
        v-model:open="open"
        :organization="selected"
        :copy="copy"
        :form-schemas="formSchemas"
        :icon-copy="iconCopy"
    />
</template>
