import { computed, ref, watch, type Ref } from 'vue';
import { router } from '@inertiajs/vue3';
import type { FormDataConvertible } from '@inertiajs/core';
import type { SchemaField, SchemaValues } from '@/types/form-schema';
import {
    bulkDefault,
    bulkFields,
    type BulkOperations,
    type BulkTagsMode,
} from './bulkOperations';

type Options = Readonly<{
    config: BulkOperations;
    ids: number[];
    removing: boolean;
}>;

export function useDirectoryBulkDialog(
    props: Options,
    open: Ref<boolean>,
    onSuccess: () => void,
) {
    const fields = computed(() => bulkFields(props.config));
    const changes = ref<SchemaValues>({});
    const errors = ref<Record<string, string>>({});
    const busy = ref(false);
    const tagsMode = ref<BulkTagsMode>('append');
    const valid = computed(
        () =>
            Object.keys(changes.value).length > 0 &&
            fields.value.every(
                (field) =>
                    !(field.key in changes.value) ||
                    !field.required ||
                    changes.value[field.key] != null,
            ),
    );
    watch(open, (value) => {
        if (value) {
            changes.value = {};
            tagsMode.value = 'append';
            errors.value = {};
        }
    });
    function toggle(field: SchemaField) {
        if (field.key in changes.value) delete changes.value[field.key];
        else changes.value[field.key] = bulkDefault(field);
    }
    function submit() {
        if (
            busy.value ||
            !props.ids.length ||
            (!props.removing && !valid.value)
        )
            return;
        busy.value = true;
        errors.value = {};
        const data = {
            ids: [...props.ids],
            ...(props.removing
                ? {}
                : {
                      changes: {
                          ...changes.value,
                          ...('tag_ids' in changes.value
                              ? { tags_mode: tagsMode.value }
                              : {}),
                      } as Record<string, FormDataConvertible>,
                  }),
        };
        router.visit(props.config.url, {
            method: props.removing ? 'delete' : 'patch',
            data,
            preserveScroll: true,
            preserveState: true,
            onError: (value) => {
                errors.value = value;
            },
            onSuccess: () => {
                open.value = false;
                onSuccess();
            },
            onFinish: () => {
                busy.value = false;
            },
        });
    }

    return { fields, changes, errors, busy, tagsMode, valid, toggle, submit };
}
