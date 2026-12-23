export type InstallationSetup = {
    revision: string;
    previewUrl: string;
    completeUrl: string;
    validateUrls: Record<string, string>;
};

export type InstallationSummary = Record<
    string,
    {
        countries?: number;
        currencies?: number;
        links?: number;
        presets?: { group: string; count: number; digest: string }[];
    }
>;

export type InstallationPreview = {
    proof: string;
    summary: InstallationSummary;
};

export class InstallationRequestError extends Error {
    constructor(public readonly code: string) {
        super(code);
    }
}

export async function postInstallation<T>(
    url: string,
    body: object,
): Promise<T> {
    const token = document.cookie
        .split('; ')
        .find((item) => item.startsWith('XSRF-TOKEN='))
        ?.slice('XSRF-TOKEN='.length);
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...(token ? { 'X-XSRF-TOKEN': decodeURIComponent(token) } : {}),
        },
        body: JSON.stringify(body),
    });
    if (!response.ok) {
        const result = await response.json().catch(() => null);
        throw new InstallationRequestError(
            typeof result?.code === 'string' ? result.code : 'failed',
        );
    }
    return (await response.json()) as T;
}
