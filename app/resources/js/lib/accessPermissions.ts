import { __ } from '@/composables/useTranslation';
import type { PermissionPresentation } from '@/types/access';

function translated(key: string, fallback: string) {
    const value = __(key);
    return value === key ? fallback : value;
}

export function permissionModule(name: string): string {
    return name.includes('.') ? name.split('.')[0]! : 'general';
}

export function operationPresentation(
    name: string,
    presentation?: PermissionPresentation,
) {
    const action = name.includes('.')
        ? name.slice(name.indexOf('.') + 1)
        : name;
    return {
        label: translated('access.operation_' + action, action),
        icon: presentation?.icon ?? 'key-round',
        tone: presentation?.tone ?? 'neutral',
    };
}

export function groupPermissions<
    T extends { name: string; presentation?: PermissionPresentation },
>(options: T[]) {
    const groups = new Map<string, T[]>();
    for (const option of options) {
        const group = permissionModule(option.name);
        const items = groups.get(group) ?? [];
        items.push(option);
        groups.set(group, items);
    }
    return [...groups].map(([key, items]) => ({
        key,
        label: translated('access.module_' + key, key),
        icon:
            items.find((item) => item.presentation)?.presentation?.groupIcon ??
            'folder',
        items,
    }));
}
