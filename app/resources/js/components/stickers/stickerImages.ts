import type { PrintableEntity } from './engine/types';

const MAX_IMAGES = 256;
const MAX_BYTES = 128 * 1024;
const rasterTypes = new Set(['image/webp', 'image/jpeg', 'image/png']);

/** Resolve authorized inventory photos before entering the isolated print document. */
export async function embedStickerImages(
    rows: PrintableEntity[],
    origin: string,
    signal: AbortSignal,
): Promise<PrintableEntity[]> {
    const urls = new Map<string, string | null>();
    function imageUrl(value: unknown): string | null {
        if (typeof value !== 'string' || !value.startsWith('/')) return null;
        try {
            const url = new URL(value, origin);
            return url.origin === origin ? url.href : null;
        } catch {
            return null;
        }
    }
    function collect(value: unknown): void {
        if (Array.isArray(value)) {
            value.forEach(collect);
        } else if (value && typeof value === 'object') {
            for (const [key, child] of Object.entries(value)) {
                if (key !== 'image') collect(child);
                else {
                    const url = imageUrl(child);
                    if (url && urls.size < MAX_IMAGES) urls.set(url, null);
                }
            }
        }
    }
    collect(rows);
    const pending = [...urls.keys()];
    let index = 0;
    async function worker() {
        while (!signal.aborted && index < pending.length) {
            const url = pending[index++];
            try {
                const response = await fetch(url, {
                    signal,
                    credentials: 'same-origin',
                    mode: 'same-origin',
                    redirect: 'error',
                });
                const mime = response.headers
                    .get('content-type')
                    ?.split(';')[0];
                if (!response.ok || !mime || !rasterTypes.has(mime)) continue;
                if (Number(response.headers.get('content-length')) > MAX_BYTES)
                    continue;
                const bytes = new Uint8Array(await response.arrayBuffer());
                if (!bytes.length || bytes.length > MAX_BYTES) continue;
                let binary = '';
                for (const byte of bytes) binary += String.fromCharCode(byte);
                urls.set(url, `data:${mime};base64,${btoa(binary)}`);
            } catch {
                // An absent, forbidden or unavailable photo must not break a label.
            }
        }
    }
    await Promise.all(
        Array.from({ length: Math.min(6, pending.length) }, worker),
    );
    function replace(value: unknown): unknown {
        if (Array.isArray(value)) return value.map(replace);
        if (!value || typeof value !== 'object') return value;
        return Object.fromEntries(
            Object.entries(value).map(([key, child]) => [
                key,
                key === 'image'
                    ? (urls.get(imageUrl(child) ?? '') ?? null)
                    : replace(child),
            ]),
        );
    }
    return rows.map((row) => ({
        ...row,
        image: urls.get(imageUrl(row.image) ?? '') ?? null,
        entity: replace(row.entity),
    }));
}
