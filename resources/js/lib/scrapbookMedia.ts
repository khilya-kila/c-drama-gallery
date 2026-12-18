import { store as uploadCanvasMedia } from '@/routes/scrapbook/media';

export async function uploadScrapbookCanvasImage(file: File): Promise<string> {
    const token = document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1];
    if (!token) {
        throw new Error('Missing CSRF token.');
    }

    const body = new FormData();
    body.append('image', file);

    const response = await fetch(uploadCanvasMedia().url, {
        method: 'POST',
        headers: {
            'X-XSRF-TOKEN': decodeURIComponent(token),
            Accept: 'application/json',
        },
        body,
    });

    if (!response.ok) {
        throw new Error('Canvas image upload failed.');
    }

    const payload: unknown = await response.json();
    if (
        typeof payload !== 'object' ||
        payload === null ||
        !('url' in payload) ||
        typeof payload.url !== 'string' ||
        !payload.url
    ) {
        throw new Error('Canvas image upload returned an invalid response.');
    }

    return payload.url;
}
