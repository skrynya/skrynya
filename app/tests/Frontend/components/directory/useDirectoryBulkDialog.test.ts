import { effectScope, nextTick, reactive, ref } from 'vue';
import { describe, expect, it, vi } from 'vite-plus/test';
import type { SchemaField } from '@/types/form-schema';
import type { BulkOperations } from '@/components/directory/bulkOperations';
import { bulkClearsValue } from '@/components/directory/bulkOperations';
import { useDirectoryBulkDialog } from '@/components/directory/useDirectoryBulkDialog';

const { visit } = vi.hoisted(() => ({ visit: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({ router: { visit } }));

function field(key: string, component: string, required = false): SchemaField {
    return {
        key,
        component,
        required,
        label: key,
        order: 0,
        readOnly: false,
        disabled: false,
        translatable: false,
        group: 'general',
        placeholder: null,
        description: null,
        props: {},
        options: [],
    };
}
const brand = field('brand_id', 'select');
const tags = field('tag_ids', 'multi-select');
const status = field('status', 'select', true);
const config: BulkOperations = {
    organizationId: 1,
    url: '/items/1/bulk',
    canEdit: true,
    canDelete: true,
    schema: { version: 1, mode: 'edit', fields: [brand, tags, status] },
    fields: [brand.key, tags.key, status.key],
};

describe('bulk dialog form', () => {
    it('submits only enabled fields, keeps errors and resets on the next opening', async () => {
        visit.mockClear();
        const scope = effectScope();
        const open = ref(false);
        const success = vi.fn();
        const props = reactive({ config, ids: [1, 2], removing: false });
        const form = scope.run(() =>
            useDirectoryBulkDialog(props, open, success),
        )!;
        open.value = true;
        await nextTick();
        form.submit();
        expect(visit).not.toHaveBeenCalled();
        form.toggle(status);
        expect(form.valid.value).toBe(false);
        form.toggle(status);
        form.toggle(tags);
        form.changes.value.tag_ids = [7];
        form.tagsMode.value = 'replace';
        form.submit();
        form.submit();
        expect(visit).toHaveBeenCalledTimes(1);
        expect(visit.mock.calls[0]?.[1]).toMatchObject({
            method: 'patch',
            data: {
                ids: [1, 2],
                changes: { tag_ids: [7], tags_mode: 'replace' },
            },
            preserveScroll: true,
            preserveState: true,
        });
        const options = visit.mock.calls[0]![1];
        options.onError({ ids: 'Rejected' });
        options.onFinish();
        expect(form.errors.value).toEqual({ ids: 'Rejected' });
        expect(form.changes.value.tag_ids).toEqual([7]);
        expect(open.value).toBe(true);
        form.toggle(tags);
        form.toggle(brand);
        form.submit();
        expect(visit.mock.calls[1]?.[1].data).toEqual({
            ids: [1, 2],
            changes: { brand_id: null },
        });
        visit.mock.calls[1]![1].onSuccess();
        visit.mock.calls[1]![1].onFinish();
        expect(open.value).toBe(false);
        expect(success).toHaveBeenCalledOnce();
        await nextTick();
        open.value = true;
        await nextTick();
        expect(form.changes.value).toEqual({});
        expect(form.errors.value).toEqual({});
        expect(form.tagsMode.value).toBe('append');
        props.removing = true;
        form.submit();
        expect(visit.mock.calls[2]?.[1]).toMatchObject({
            method: 'delete',
            data: { ids: [1, 2] },
        });
        expect(visit.mock.calls[2]?.[1].data).not.toHaveProperty('changes');
        scope.stop();
    });

    it('only warns about explicitly cleared optional values and replacement of tags', () => {
        expect(bulkClearsValue(brand, {}, 'append')).toBe(false);
        expect(bulkClearsValue(brand, { brand_id: null }, 'append')).toBe(true);
        expect(bulkClearsValue(status, { status: null }, 'replace')).toBe(
            false,
        );
        expect(bulkClearsValue(tags, { tag_ids: [] }, 'append')).toBe(false);
        expect(bulkClearsValue(tags, { tag_ids: [] }, 'replace')).toBe(true);
    });
});
