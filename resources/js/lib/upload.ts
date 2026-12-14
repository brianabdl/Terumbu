/**
 * Sends one request the way the phone composer needs it (SIT-006): a form
 * with real upload progress, answered as JSON, never throwing, so the
 * caller can keep the note and offer *Coba lagi* for the one that failed.
 */

export type UploadResult = {
    ok: boolean;
    status: number;
    data: { id?: number; message?: string; errors?: Record<string, string[]> };
};

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export function sendForm(
    url: string,
    body: FormData,
    onProgress?: (percent: number) => void,
): Promise<UploadResult> {
    return new Promise((resolve) => {
        const request = new XMLHttpRequest();
        request.open('POST', url);
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        request.setRequestHeader('X-XSRF-TOKEN', xsrfToken());

        request.upload.onprogress = (event) => {
            if (event.lengthComputable) {
                onProgress?.(Math.round((event.loaded / event.total) * 100));
            }
        };
        request.onload = () => {
            let data: UploadResult['data'] = {};

            try {
                data = JSON.parse(request.responseText) as UploadResult['data'];
            } catch {
                // A non-JSON answer (such as a gateway error) has no detail.
            }

            resolve({
                ok: request.status >= 200 && request.status < 300,
                status: request.status,
                data,
            });
        };
        request.onerror = () => resolve({ ok: false, status: 0, data: {} });
        request.ontimeout = () => resolve({ ok: false, status: 0, data: {} });
        request.send(body);
    });
}

/** The first validation message in an answer, if there is one. */
export function firstError(result: UploadResult): string | null {
    const first = Object.values(result.data.errors ?? {})[0]?.[0];

    return first ?? result.data.message ?? null;
}
