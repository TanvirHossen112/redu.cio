export type ApiErrors = Record<string, string[]>;

export type ApiResult<T> =
    | { ok: true; status: number; data: T }
    | { ok: false; status: number; message: string; errors: ApiErrors };

type ErrorBody = { message?: string; errors?: ApiErrors };

type JsonRequestInit = Omit<RequestInit, 'headers'> & {
    headers?: Record<string, string>;
};

/**
 * Send a JSON request to the API and normalise success and error responses.
 */
export async function requestJson<T>(
    url: string,
    init: JsonRequestInit = {},
): Promise<ApiResult<T>> {
    let response: Response;

    try {
        response = await fetch(url, {
            ...init,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                ...init.headers,
            },
        });
    } catch {
        return {
            ok: false,
            status: 0,
            message: 'Could not reach the server. Check your connection.',
            errors: {},
        };
    }

    const body: unknown =
        response.status === 204
            ? null
            : await response.json().catch(() => null);

    if (response.ok) {
        return { ok: true, status: response.status, data: body as T };
    }

    const errorBody = (body ?? {}) as ErrorBody;

    return {
        ok: false,
        status: response.status,
        message: messageForStatus(response.status, errorBody.message),
        errors: errorBody.errors ?? {},
    };
}

function messageForStatus(status: number, fallback?: string): string {
    switch (status) {
        case 403:
            return 'That delete token does not match this link.';
        case 404:
            return 'No link answers to that name.';
        case 429:
            return 'Too many requests. Please wait a minute.';
        default:
            return fallback ?? 'Something went wrong. Try again.';
    }
}

/**
 * Copy text to the clipboard, returning whether it worked.
 */
export async function copyToClipboard(text: string): Promise<boolean> {
    try {
        await navigator.clipboard.writeText(text);

        return true;
    } catch {
        return false;
    }
}

/**
 * Determine whether the browser lets pages read text from the clipboard.
 */
export function canReadClipboard(): boolean {
    return typeof navigator.clipboard?.readText === 'function';
}

/**
 * Read text from the clipboard, returning null when access is denied.
 */
export async function readFromClipboard(): Promise<string | null> {
    try {
        return await navigator.clipboard.readText();
    } catch {
        return null;
    }
}
