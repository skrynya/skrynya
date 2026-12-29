import { computed, onScopeDispose, reactive, ref, watch, type Ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { __ } from '@/composables/useTranslation';
import { quickPlacementOptions, quickPlace } from '@/routes/items';
import type { ItemRow, PlacementDestination } from '@/types/items';
import type { SchemaValue } from '@/types/form-schema';
import { normalizePlacementQuantity } from '@/lib/placementQuantity';
import {
    emptyQuickPlacement,
    placementData,
    placementId,
    placementIdentityRequired,
    placementQuantityValid,
    placementSelector,
    validQuickPlacement,
    type QuickPlacementData,
} from './quickPlacementState';

type Context = {
    organizationId: number;
    item: Pick<ItemRow, 'id'>;
    destination: PlacementDestination;
    fixedDestinationId?: number;
};

export function useQuickPlacement(props: Context, open: Ref<boolean>) {
    const data = ref<QuickPlacementData | null>(null);
    const loading = ref(false);
    const failed = ref(false);
    const busy = ref(false);
    const errors = ref<string[]>([]);
    const form = reactive(emptyQuickPlacement(props.destination));
    const args = computed(() => ({
        organization: props.organizationId,
        item: props.item.id,
    }));
    const contextKey = computed(
        () =>
            `${props.organizationId}:${props.item.id}:${props.destination}:${props.fixedDestinationId ?? ''}`,
    );
    let revision = 0;
    let loadedKey: string | null = null;
    const current = (request: number, key: string) =>
        revision === request && contextKey.value === key && open.value;

    watch(
        [open, contextKey],
        async ([visible, key], _, onCleanup) => {
            const request = ++revision;
            loadedKey = null;
            data.value = null;
            loading.value = visible;
            failed.value = false;
            busy.value = false;
            errors.value = [];
            Object.assign(form, emptyQuickPlacement(props.destination));
            if (!visible) return;

            const controller = new AbortController();
            onCleanup(() => controller.abort());
            try {
                const url = new URL(
                    quickPlacementOptions.url(args.value),
                    window.location.origin,
                );
                url.searchParams.set('destination', props.destination);
                if (props.fixedDestinationId)
                    url.searchParams.set(
                        'destination_id',
                        String(props.fixedDestinationId),
                    );
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                if (!response.ok) throw new Error('Placement unavailable');
                const body = placementData(
                    await response.json(),
                    props.item.id,
                );
                if (!body) throw new Error('Invalid placement response');
                if (!controller.signal.aborted && current(request, key)) {
                    loadedKey = key;
                    data.value = body;
                    if (
                        props.fixedDestinationId &&
                        body.destinations.some(
                            (option) =>
                                option.value === props.fixedDestinationId &&
                                !option.disabled,
                        )
                    ) {
                        form.destination_id = props.fixedDestinationId;
                    }
                    form.quantity = placementIdentityRequired(body.item)
                        ? '1'
                        : String(Math.min(1, Number(body.item.available)));
                }
            } catch {
                if (!controller.signal.aborted && current(request, key))
                    failed.value = true;
            } finally {
                if (!controller.signal.aborted && current(request, key))
                    loading.value = false;
            }
        },
        { immediate: true },
    );

    onScopeDispose(() => {
        revision++;
    });

    const presentation = {
        container: {
            icon: 'box',
            title: 'item.quick_add_to_container',
            label: 'container.choose_container',
        },
        room: {
            icon: 'fluent:conference-room-28-filled',
            title: 'item.quick_add_to_room',
            label: 'item.room',
        },
        equipment: {
            icon: 'archive',
            title: 'equipment.place_equipment',
            label: 'equipment.title',
        },
        shelf: {
            icon: 'shelving-unit',
            title: 'equipment.place_shelf',
            label: 'equipment.shelf',
        },
    };
    const destinationIcon = computed(
        () => presentation[props.destination].icon,
    );
    const title = computed(() => __(presentation[props.destination].title));
    const destinationField = computed(() =>
        placementSelector(
            'destination_id',
            __(presentation[props.destination].label),
            data.value?.destinations ?? [],
            destinationIcon.value,
        ),
    );
    const identityRequired = computed(
        () => !!data.value && placementIdentityRequired(data.value.item),
    );
    const identityField = computed(() => {
        const tracked = !!data.value?.item.tracked;
        const icon = tracked ? 'boxes' : 'hash';
        return placementSelector(
            tracked ? 'bundle_instance_id' : 'serial_number_id',
            __(tracked ? 'item.bundle_instance' : 'item.serial_number'),
            (data.value?.item.choices ?? []).map((choice) => ({
                value: choice.id,
                label: choice.label,
                icon,
                disabled: false,
            })),
            icon,
        );
    });
    const identity = computed(() =>
        data.value?.item.tracked
            ? form.bundle_instance_id
            : form.serial_number_id,
    );
    function setDestination(value: SchemaValue) {
        if (!props.fixedDestinationId) form.destination_id = placementId(value);
    }
    function setIdentity(value: SchemaValue) {
        const id = placementId(value);
        form.bundle_instance_id = data.value?.item.tracked ? id : null;
        form.serial_number_id = data.value?.item.tracked ? null : id;
    }
    function setQuantity(value: string | number) {
        form.quantity = normalizePlacementQuantity(value);
    }

    const quantityValid = computed(
        () =>
            !!data.value &&
            placementQuantityValid(data.value.item, form.quantity),
    );
    const valid = computed(
        () =>
            open.value &&
            loadedKey === contextKey.value &&
            !!data.value &&
            form.destination === props.destination &&
            validQuickPlacement(data.value, form),
    );
    function submit() {
        if (!valid.value || busy.value || loading.value) return;
        const request = revision;
        const key = contextKey.value;
        busy.value = true;
        errors.value = [];
        router.post(
            quickPlace.url(args.value),
            { ...form },
            {
                preserveScroll: true,
                onSuccess: () => {
                    if (current(request, key)) open.value = false;
                },
                onError: (values) => {
                    if (current(request, key))
                        errors.value = Object.values(values).filter(
                            (message): message is string =>
                                typeof message === 'string',
                        );
                },
                onFinish: () => {
                    if (current(request, key)) busy.value = false;
                },
            },
        );
    }

    return {
        data,
        loading,
        failed,
        busy,
        errors,
        form,
        title,
        destinationIcon,
        destinationField,
        identityRequired,
        identityField,
        identity,
        quantityValid,
        valid,
        setDestination,
        setIdentity,
        setQuantity,
        submit,
    };
}
