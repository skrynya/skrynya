<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import IconPicker from '@/components/IconPicker.vue';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import InputField from '@/components/forms/InputField.vue';
import FormField from '@/components/forms/FormField.vue';
import AccessPicker from './AccessPicker.vue';
import FormDialog from '@/components/forms/FormDialog.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import type { DeleteConfirmation } from '@/types/delete-confirmation';
import { useAccessModal } from './useAccessModal';
import type {
    AccessKind,
    AccessOption,
    AccessOrganization,
    AccessRow,
} from '@/types/access';

const props = defineProps<{
    kind: AccessKind;
    organization: AccessOrganization;
    row: AccessRow | null;
    roles: AccessOption[];
    permissions: AccessOption[];
    removing: boolean;
    deleteDialog: DeleteConfirmation | null;
    iconCopy: IconPickerCopy;
}>();
const open = defineModel<boolean>('open', { required: true });
const {
    form,
    deletion,
    title,
    description,
    icon,
    roleFields,
    userFields,
    emailField,
    grants,
    canSubmit,
    submit,
} = useAccessModal(props, open);
const editingProtected = computed(
    () => roleFields.value && !!props.row?.protected && !!props.row.editable,
);
const permissionOptions = computed(() => {
    if (!editingProtected.value) return props.permissions;
    const locked = new Set(props.row?.requiredPermissionIds ?? []);
    return props.permissions.map((permission) => ({
        ...permission,
        assignable: !locked.has(permission.id),
    }));
});
</script>
<template>
    <DeleteConfirmationDialog
        v-if="removing && row && deletion && deleteDialog"
        v-model:open="open"
        :definition="deleteDialog"
        :name="row.name"
        :url="deletion.route.url"
        :payload="deletion.data"
    />
    <FormDialog
        v-else-if="!removing"
        v-model:open="open"
        :title="title"
        :description="description"
        :icon="icon"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :action-icon="row ? 'check' : 'plus'"
        :busy="form.processing"
        :submit-disabled="!canSubmit"
        wide
        @submit="submit"
    >
        <InputField
            v-if="roleFields || userFields"
            id="access-name"
            v-model="form.name"
            :label="__('access.name')"
            :error="form.errors.name"
            required
            maxlength="255"
            autocomplete="off"
            :disabled="form.processing || editingProtected"
        />
        <p
            v-if="editingProtected"
            class="rounded-lg border border-brand-tint/20 bg-brand-tint/5 p-3 text-xs text-muted-foreground"
        >
            {{ __('access.protected_role_notice') }}
        </p>
        <FormField
            v-if="roleFields"
            id="access-icon"
            :label="__('access.icon')"
            :error="form.errors.icon"
        >
            <IconPicker
                v-model="form.icon"
                trigger-id="access-icon"
                :labels="iconCopy"
                fallback="shield-check"
                :disabled="form.processing"
                allow-clear
            />
        </FormField>
        <InputField
            v-if="emailField"
            id="access-email"
            v-model="form.email"
            :label="__('access.email')"
            :error="form.errors.email"
            required
            type="email"
            autocomplete="off"
            :disabled="form.processing"
        />
        <template v-if="userFields">
            <InputField
                id="access-password"
                v-model="form.password"
                :label="__('access.password')"
                :error="form.errors.password"
                required
                type="password"
                autocomplete="new-password"
                :disabled="form.processing"
            />
            <InputField
                id="access-confirmation"
                v-model="form.password_confirmation"
                :label="__('access.password_confirmation')"
                :error="form.errors.password_confirmation"
                required
                type="password"
                autocomplete="new-password"
                :disabled="form.processing"
            />
            <p class="text-xs text-muted-foreground">
                {{ __('access.verify_notice') }}
            </p>
        </template>
        <FormField
            v-if="grants"
            id="access-roles"
            :label="__('access.roles')"
            :error="form.errors.role_ids"
        >
            <AccessPicker
                id="role-pick"
                v-model="form.role_ids"
                :options="roles"
                :disabled="form.processing"
            />
        </FormField>
        <FormField
            v-if="roleFields || grants"
            id="access-permissions"
            :label="
                __(
                    'access.' +
                        (kind === 'users'
                            ? 'direct_permissions'
                            : 'permissions'),
                )
            "
            :error="form.errors.permission_ids"
        >
            <AccessPicker
                id="permission-pick"
                v-model="form.permission_ids"
                :options="permissionOptions"
                :disabled="form.processing"
                grouped
            />
        </FormField>
        <p
            v-for="(error, key) in form.errors"
            :key="key"
            class="text-sm text-destructive"
            role="alert"
        >
            {{ error }}
        </p>
    </FormDialog>
</template>
