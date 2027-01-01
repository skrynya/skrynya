import { prepare } from '@/routes/stickers';
import type { StickerIdentity } from '@/types/stickers';
import type { PrintableEntity, QrMap } from './engine/types';

export async function prepareStickerRecords(
    organization: number,
    records: StickerIdentity[],
    includeLogo: boolean,
    signal: AbortSignal,
): Promise<{ data: PrintableEntity[]; qr: QrMap }> {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith('XSRF-TOKEN='));
    const response = await fetch(prepare.url(organization), {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': cookie
                ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length))
                : '',
        },
        body: JSON.stringify({ records, include_logo: includeLogo }),
        signal,
    });
    if (!response.ok) throw new Error('Unavailable');
    return await response.json();
}
