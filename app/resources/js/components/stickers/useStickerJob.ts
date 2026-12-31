import { computed, reactive, ref, watch } from 'vue';
import { entities, prepare } from '@/routes/stickers';
import { stickerKey, type StickerType } from '@/types/stickers';
import { usePrintQueue } from './usePrintQueue';
import {
    defaultSettings,
    normalizeParts,
    templateSettings,
} from './stickerSettings';
import type { PrintableEntity, PrintTemplate, QrMap } from './engine/types';
import { computeAutoFilledItems } from './engine/printRecipe';
import { createStickerPagePlan } from './engine/printPagePlan';
import { generatePrintPayload } from './engine/printPayload';
import { encodeCode128B } from './engine/barcode128';
import type { StickerPalette } from './stickerPalette';
import { buildStickerPrintOptions } from './stickerPrintOptions';
import { embedStickerImages } from './stickerImages';

type Props = {
    organization: { id: number; name: string };
    palette?: StickerPalette;
    types: StickerType[];
    templates: PrintTemplate[];
};
function token() {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith('XSRF-TOKEN='));
    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}
export function useStickerJob(props: Props) {
    const queue = usePrintQueue(() => props.organization.id);
    const search = ref(''),
        type = ref<StickerType | 'all'>('all'),
        searchLoading = ref(false),
        searchFailed = ref(false);
    const options = ref<PrintableEntity[]>([]);
    const loaded = ref<PrintableEntity[]>([]),
        qr = ref<QrMap>({});
    const preparing = ref(false),
        failed = ref(false),
        revision = ref(0);
    const copies = reactive<Record<string, number>>({});
    const settings = ref(defaultSettings());
    const templateId = ref<number | null>(null);
    const chosen = computed(
        () =>
            props.templates.find((t) => Number(t.id) === templateId.value) ??
            null,
    );
    const matches = (template: PrintTemplate) =>
        queue.records.value.every(
            (r) =>
                !template.entity_types?.length ||
                template.entity_types.includes('all') ||
                template.entity_types.includes(r.type),
        );
    const compatibleTemplates = computed(() => props.templates.filter(matches));
    let initialized = false;
    watch(
        queue.records,
        (records) => {
            if (records.length && !initialized) {
                initialized = true;
                const standard = compatibleTemplates.value.find(
                    (t) => t.is_default,
                );
                if (standard) chooseTemplate(Number(standard.id));
            }
            if (chosen.value && !matches(chosen.value)) chooseTemplate(null);
        },
        { immediate: true },
    );
    watch(
        () => props.organization.id,
        () => {
            initialized = false;
            templateId.value = null;
            settings.value = defaultSettings();
            search.value = '';
            type.value = 'all';
            for (const key of Object.keys(copies)) delete copies[key];
        },
        { flush: 'sync' },
    );
    function chooseTemplate(id: number | null) {
        templateId.value = id;
        const row = props.templates.find((t) => Number(t.id) === id);
        if (row) settings.value = templateSettings(row);
        else settings.value = defaultSettings();
    }
    watch(
        [search, type, () => props.organization.id],
        ([query, kind, org], _, onCleanup) => {
            const controller = new AbortController();
            searchLoading.value = true;
            searchFailed.value = false;
            options.value = [];
            const timer = setTimeout(
                async () => {
                    try {
                        const response = await fetch(
                            entities.url(org, {
                                query: { type: kind, search: query.trim() },
                            }),
                            {
                                headers: { Accept: 'application/json' },
                                signal: controller.signal,
                            },
                        );
                        if (!response.ok) throw new Error('Unavailable');
                        const body = (await response.json()) as {
                            data: PrintableEntity[];
                        };
                        if (!controller.signal.aborted)
                            options.value = body.data;
                    } catch {
                        if (!controller.signal.aborted)
                            searchFailed.value = true;
                    } finally {
                        if (!controller.signal.aborted)
                            searchLoading.value = false;
                    }
                },
                query.trim() ? 200 : 0,
            );
            onCleanup(() => {
                clearTimeout(timer);
                controller.abort();
            });
        },
        { immediate: typeof window !== 'undefined' },
    );
    watch(
        [
            queue.records,
            () => props.organization.id,
            () => settings.value.include_logo,
            () => settings.value.show_image,
            revision,
        ],
        async ([records, org, include_logo, show_image], _, onCleanup) => {
            const controller = new AbortController();
            onCleanup(() => controller.abort());
            loaded.value = [];
            qr.value = {};
            failed.value = false;
            preparing.value = records.length > 0;
            if (!records.length) return;
            try {
                const response = await fetch(prepare.url(org), {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-XSRF-TOKEN': token(),
                    },
                    body: JSON.stringify({ records, include_logo }),
                    signal: controller.signal,
                });
                if (!response.ok) throw new Error('Unavailable');
                const body = (await response.json()) as {
                    data: PrintableEntity[];
                    qr: QrMap;
                };
                const rows = show_image
                    ? await embedStickerImages(
                          body.data,
                          window.location.origin,
                          controller.signal,
                      )
                    : body.data;
                if (!controller.signal.aborted) {
                    loaded.value = rows;
                    qr.value = body.qr;
                }
            } catch {
                if (!controller.signal.aborted) failed.value = true;
            } finally {
                if (!controller.signal.aborted) preparing.value = false;
            }
        },
        { immediate: typeof window !== 'undefined' },
    );
    const selected = computed(() =>
        queue.records.value.map((record) => {
            const item =
                loaded.value.find(
                    (x) => x.type === record.type && Number(x.id) === record.id,
                ) ??
                options.value.find(
                    (x) => x.type === record.type && Number(x.id) === record.id,
                );
            return {
                ...record,
                title: item?.title ?? '#' + record.id,
                code: item?.code ?? '',
                copies: copies[stickerKey(record)] ?? 1,
            };
        }),
    );
    function setCopies(
        record: { type: StickerType; id: number },
        value: unknown,
    ) {
        copies[stickerKey(record)] = Math.max(
            1,
            Math.min(99, Math.trunc(Number(value) || 1)),
        );
    }
    const recipe = computed<PrintTemplate | null>(() =>
        chosen.value
            ? {
                  ...chosen.value,
                  items_config: normalizeParts(chosen.value, settings.value),
              }
            : null,
    );
    const printOptions = computed(() =>
        buildStickerPrintOptions(
            settings.value,
            recipe.value,
            props.palette,
            qr.value,
            new Date().toLocaleDateString(),
        ),
    );
    const totalRequested = computed(
        () =>
            selected.value.reduce((sum, row) => sum + row.copies, 0) *
            (recipe.value?.items_config.reduce((sum, p) => sum + p.copies, 0) ||
                1),
    );
    const tooMany = computed(() => totalRequested.value > 600);
    const expanded = computed(() => {
        if (
            tooMany.value ||
            preparing.value ||
            failed.value ||
            loaded.value.length !== queue.records.value.length
        )
            return [];
        const rows = loaded.value.map((row) => ({
            ...row,
            copies: copies[row.type + ':' + row.id] ?? 1,
        }));
        return computeAutoFilledItems(
            rows,
            printOptions.value,
            recipe.value,
        ).map((row) => ({ ...row, copies: 1 }));
    });
    const invalidBarcode = computed(() =>
        expanded.value.some(
            (row) =>
                (row.variantOverride ?? printOptions.value.variant) !==
                    'qr_only' &&
                (row.barcodeTypeOverride ?? printOptions.value.barcodeType) ===
                    'code128' &&
                !encodeCode128B(row.code),
        ),
    );
    const plan = computed(() =>
        createStickerPagePlan(expanded.value, printOptions.value),
    );
    const payload = computed(() =>
        invalidBarcode.value
            ? null
            : generatePrintPayload(expanded.value, printOptions.value),
    );
    return {
        queue,
        search,
        type,
        searchLoading,
        searchFailed,
        options,
        selected,
        preparing,
        failed,
        revision,
        settings,
        templateId,
        chooseTemplate,
        compatibleTemplates,
        setCopies,
        expanded,
        plan,
        payload,
        tooMany,
        invalidBarcode,
        qr,
    };
}
