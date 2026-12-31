import { effectScope, nextTick, reactive } from 'vue';
import { expect, it, vi } from 'vite-plus/test';
import { router } from '@inertiajs/vue3';
import { usePrintTemplateDirectory } from '@/components/print-templates/usePrintTemplateDirectory';
import { usePrintTemplateDialogs } from '@/components/print-templates/usePrintTemplateDialogs';
import { useDirectoryQuery } from '@/components/directory/useDirectoryQuery';
import type { PrintTemplate } from '@/components/stickers/engine/types';

vi.mock('@inertiajs/vue3', () => ({ router: { get: vi.fn(), post: vi.fn() } }));
vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

const system: PrintTemplate = {
    id: 9,
    name: 'Preset',
    printer_type: 'standard',
    color_schema: 'type_colored',
    barcode_type: 'qr',
    items_config: [],
    is_system: true,
    is_default: false,
};
const custom: PrintTemplate = {
    ...system,
    id: 10,
    is_system: false,
    name: 'Custom',
};
const navigation = { preserveState: true, preserveScroll: true, replace: true };

it('keeps template filters and search scoped to the currently selected organization', async () => {
    const scope = effectScope();
    const props = reactive({
        organization: { id: 1, name: 'First' },
        canCreate: true,
        filters: {
            search: 'label',
            entity_type: 'container' as string | null,
            printer_type: null as string | null,
        },
    });
    const { filters, config, search } = scope.run(() =>
        usePrintTemplateDirectory(props),
    )!;
    search();
    expect(router.get).toHaveBeenLastCalledWith(
        '/print-templates/1',
        { search: 'label', entity_type: 'container' },
        navigation,
    );
    filters.printer_type = 'thermal';
    search();
    expect(router.get).toHaveBeenLastCalledWith(
        '/print-templates/1',
        { search: 'label', entity_type: 'container', printer_type: 'thermal' },
        navigation,
    );
    props.organization = { id: 2, name: 'Second' };
    props.filters = { search: '', entity_type: null, printer_type: 'standard' };
    props.canCreate = false;
    await nextTick();
    expect(config.value.create?.enabled).toBe(false);
    search();
    expect(router.get).toHaveBeenLastCalledWith(
        '/print-templates/2',
        { printer_type: 'standard' },
        navigation,
    );
    scope.stop();
});

it('shared directory query keeps meaningful false and zero filters and removes unavailable keys', async () => {
    const scope = effectScope();
    const props = reactive({
        organization: { id: 3 },
        filters: { count: 0, active: false, search: '' } as Record<
            string,
            string | number | boolean | null
        >,
    });
    const { filters, search } = scope.run(() =>
        useDirectoryQuery(props, (id) => `/directory/${id}`),
    )!;
    search();
    expect(router.get).toHaveBeenLastCalledWith(
        '/directory/3',
        { count: 0, active: false },
        navigation,
    );
    props.filters = { count: 4 };
    await nextTick();
    expect(filters).toEqual({ count: 4 });
    scope.stop();
});

it('protects preset structure but allows palette editing and authorized actions', () => {
    vi.mocked(router.post).mockClear();
    const scope = effectScope();
    const props = reactive({
        organization: { id: 1 },
        canCreate: true,
        canEdit: true,
        canDelete: true,
    });
    const dialogs = scope.run(() => usePrintTemplateDialogs(props))!;
    dialogs.edit(system);
    dialogs.remove(system);
    expect(dialogs.editor.open).toBe(false);
    dialogs.action(system, 'palette');
    expect(dialogs.paletteEditor).toMatchObject({ open: true, row: system });
    dialogs.action(system, 'duplicate');
    expect(router.post).toHaveBeenLastCalledWith(
        '/print-templates/1/9/duplicate',
        {},
        { preserveScroll: true },
    );
    dialogs.action(system, 'default');
    expect(router.post).toHaveBeenLastCalledWith(
        '/print-templates/1/9/default',
        {},
        { preserveScroll: true },
    );
    dialogs.remove(custom);
    expect(dialogs.editor).toMatchObject({
        open: true,
        row: custom,
        removing: true,
    });
    expect(dialogs.removeUrl.value).toBe('/print-templates/1/10');
    expect(dialogs.paletteEditor.open).toBe(false);
    props.organization.id = 2;
    expect(dialogs.editor.row).toBeNull();
    expect(dialogs.paletteEditor.row).toBeNull();
    props.canEdit = false;
    props.canCreate = false;
    props.canDelete = false;
    dialogs.action(system, 'palette');
    dialogs.action(system, 'duplicate');
    dialogs.action(system, 'default');
    dialogs.edit(custom);
    dialogs.remove(custom);
    expect(dialogs.editor.open).toBe(false);
    expect(dialogs.paletteEditor.open).toBe(false);
    expect(router.post).toHaveBeenCalledTimes(2);
    scope.stop();
});
