import { useForm } from '@inertiajs/vue3';
import type { SpatialObject } from '@/types/spatial';

export function useSpatialSelectionForm() {
    const form = useForm({
        key: '',
        epoch: '',
        selected: false,
        revision: null as string | null,
        generation: null as string | null,
        section_id: null as number | null,
        shelf_id: null as number | null,
    });
    function toggle(
        object: SpatialObject,
        selected: boolean,
        epoch: string,
        url: string,
        location = {
            section_id: null as number | null,
            shelf_id: null as number | null,
        },
    ) {
        if (form.processing || !object.editable || object.included === selected)
            return;
        Object.assign(form, {
            key: object.key,
            epoch,
            selected,
            ...location,
            revision: object.pose?.revision ?? null,
            generation: object.pose?.generation ?? null,
        });
        form.patch(url, { preserveScroll: true, preserveState: true });
    }
    return { form, toggle };
}
