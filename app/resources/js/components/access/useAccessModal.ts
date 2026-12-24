import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import type { Ref } from 'vue';
import { __ } from '@/composables/useTranslation';
import {
    accessRequest,
    initialAccessForm,
    resolveAccessAction,
    roleDeleteRequest,
} from './accessModalActions';
import type { AccessModalContext } from './accessModalActions';

export function useAccessModal(props: AccessModalContext, open: Ref<boolean>) {
    const form = useForm(initialAccessForm());
    const action = computed(() => resolveAccessAction(props));
    const mode = computed(() => action.value?.mode);
    const roleFields = computed(
        () => mode.value === 'add_role' || mode.value === 'edit_role',
    );
    const userFields = computed(() => mode.value === 'add_user');
    const emailField = computed(
        () => userFields.value || mode.value === 'add_member',
    );
    const grants = computed(
        () => mode.value === 'add_member' || mode.value === 'edit_access',
    );

    const title = computed(() => __('access.' + (mode.value ?? 'edit_access')));
    const description = computed(
        () =>
            props.row?.name ??
            props.organization?.name ??
            __('access.global_description'),
    );
    const icon = computed(() => {
        if (roleFields.value) return form.icon || 'shield-check';
        return 'users';
    });

    watch(
        open,
        (value) => {
            form.resetAndClearErrors();
            Object.assign(
                form,
                value
                    ? initialAccessForm(props.row, props.organization)
                    : initialAccessForm(),
            );
        },
        { immediate: true },
    );

    function submit() {
        if (form.processing || !open.value || !action.value || props.removing)
            return;
        const request = accessRequest(action.value, form.data());

        form.transform(() => request.data).submit(request.route, {
            preserveScroll: true,
            onSuccess: () => {
                open.value = false;
            },
        });
    }

    const deletion = computed(() => {
        if (action.value?.mode !== 'delete_role' || !props.row?.deletable)
            return null;
        return roleDeleteRequest(action.value);
    });

    return {
        form,
        deletion,
        title,
        description,
        icon,
        roleFields,
        userFields,
        emailField,
        grants,
        canSubmit: computed(() => action.value !== null && !props.removing),
        submit,
    };
}
