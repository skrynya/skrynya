import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { select } from '@/routes/organization';

export function useOrganizationSwitch(onSelected?: () => void) {
    const switching = ref(false);

    function switchTo(id: number) {
        if (switching.value) return;
        switching.value = true;
        router.flushAll();
        router.post(
            select.url(),
            { organization_id: id },
            {
                preserveScroll: false,
                preserveState: false,
                onSuccess: () => onSelected?.(),
                onFinish: () => {
                    switching.value = false;
                },
            },
        );
    }

    return { switching, switchTo };
}
