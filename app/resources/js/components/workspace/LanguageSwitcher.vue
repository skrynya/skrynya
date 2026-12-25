<script setup lang="ts">
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import CountryFlag from '@/components/CountryFlag.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import {
    DropdownMenu,
    DropdownMenuRadioItem,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/composables/useTranslation';
import { update as updateLocale } from '@/routes/locale';
import WorkspaceSwitcherTrigger from './WorkspaceSwitcherTrigger.vue';
import WorkspaceSwitcherMenu from './WorkspaceSwitcherMenu.vue';

const props = defineProps<{ label: string; expanded: boolean }>();
const emit = defineEmits<{ selected: [] }>();
const { currentLocale, availableLocales } = useTranslation();
const switching = ref(false);
const current = computed(() =>
    availableLocales.value.find(({ code }) => code === currentLocale.value),
);
const currentLabel = computed(
    () => current.value?.label ?? currentLocale.value,
);

function select(value: unknown) {
    if (
        typeof value !== 'string' ||
        value === currentLocale.value ||
        switching.value ||
        !availableLocales.value.some(({ code }) => code === value)
    )
        return;

    switching.value = true;
    router.post(
        updateLocale.url(),
        { locale: value },
        {
            preserveScroll: true,
            onSuccess: () => emit('selected'),
            onFinish: () => {
                switching.value = false;
            },
        },
    );
}
</script>

<template>
    <DropdownMenu>
        <WorkspaceSwitcherTrigger
            :label="props.label"
            :title="currentLabel"
            :action="props.label + ': ' + currentLabel"
            :expanded="expanded"
            :disabled="switching || availableLocales.length < 2"
        >
            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-tint/10 text-brand dark:bg-brand-tint/15"
            >
                <CountryFlag v-if="current?.flag" :code="current.flag" />
                <DynamicIcon v-else name="languages" class="size-5" />
            </span>
        </WorkspaceSwitcherTrigger>
        <WorkspaceSwitcherMenu
            :active-value="currentLocale"
            :directory-link="null"
            :label="props.label"
            :expanded="expanded"
            @select="select"
        >
            <DropdownMenuRadioItem
                v-for="language in availableLocales"
                :key="language.code"
                :value="language.code"
                class="cursor-pointer gap-2 py-2"
            >
                <CountryFlag v-if="language.flag" :code="language.flag" />
                <DynamicIcon
                    v-else
                    name="languages"
                    class="size-4 text-muted-foreground"
                />
                <span class="min-w-0 truncate">{{ language.label }}</span>
            </DropdownMenuRadioItem>
        </WorkspaceSwitcherMenu>
    </DropdownMenu>
</template>
