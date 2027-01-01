import {
    canReadClipboard,
    copyToClipboard,
    readFromClipboard,
    requestJson,
} from './api';
import { renderSVG } from 'uqr';
import type { ApiErrors } from './api';

type CreatedLink = {
    code: string;
    short_url: string;
    long_url: string;
    expires_at: string;
    delete_token: string;
};

/**
 * Alpine component for the main "shorten a link" form.
 */
export default function shortener(
    endpoint: string,
    defaultExpiry: string,
    timeZone: string,
) {
    return {
        url: '',
        alias: '',
        expiryChoice: defaultExpiry,
        customExpiryDate: '',
        showOptions: false,
        canPaste: canReadClipboard(),
        isSubmitting: false,
        message: '',
        errors: {} as ApiErrors,
        result: null as CreatedLink | null,
        copied: '' as '' | 'url' | 'token',
        idempotencyKey: null as string | null,

        /**
         * Forget the retry key whenever the form changes, so an edited form
         * creates a new link instead of replaying the previous one.
         */
        init(this: {
            $watch: (expression: string, callback: () => void) => void;
            idempotencyKey: string | null;
        }) {
            for (const field of [
                'url',
                'alias',
                'expiryChoice',
                'customExpiryDate',
            ]) {
                this.$watch(field, () => {
                    this.idempotencyKey = null;
                });
            }
        },

        async submit() {
            if (this.isSubmitting) {
                return;
            }

            this.isSubmitting = true;
            this.message = '';
            this.errors = {};
            this.idempotencyKey ??= crypto.randomUUID();

            const payload: Record<string, string | number> = {
                url: this.url.trim(),
            };

            if (this.alias.trim() !== '') {
                payload.alias = this.alias.trim();
            }

            const expiresAt =
                this.expiryChoice === 'custom'
                    ? this.customExpiryDate
                    : this.expiryChoice;

            if (expiresAt === '') {
                this.isSubmitting = false;
                this.errors = { expires_at: ['Pick an expiry date.'] };

                return;
            }

            payload.expires_at = expiresAt;

            const response = await requestJson<{ data: CreatedLink }>(
                endpoint,
                {
                    method: 'POST',
                    headers: { 'Idempotency-Key': this.idempotencyKey },
                    body: JSON.stringify(payload),
                },
            );

            this.isSubmitting = false;

            if (!response.ok) {
                this.message = response.message;
                this.errors = response.errors;

                return;
            }

            this.result = response.data.data;
            this.idempotencyKey = null;
        },

        /**
         * Fill the URL field from the clipboard.
         */
        async paste() {
            const text = await readFromClipboard();

            if (text === null) {
                this.message =
                    'Clipboard access was blocked. Paste with Ctrl+V instead.';

                return;
            }

            this.url = text.trim();
            this.message = '';
            this.errors = {};
        },

        /**
         * Render the short link as an SVG QR code (dark on light for scanners).
         */
        qrCode(): string {
            if (this.result === null) {
                return '';
            }

            return renderSVG(this.result.short_url, {
                border: 2,
                whiteColor: '#ece7dc',
                blackColor: '#0a0c11',
            });
        },

        firstError(field: string): string {
            return this.errors[field]?.[0] ?? '';
        },

        async copy(kind: 'url' | 'token') {
            if (this.result === null) {
                return;
            }

            const text =
                kind === 'url'
                    ? this.result.short_url
                    : this.result.delete_token;

            if (await copyToClipboard(text)) {
                this.copied = kind;
                setTimeout(() => {
                    this.copied = '';
                }, 1800);
            }
        },

        formatDate(isoDate: string): string {
            return new Date(isoDate).toLocaleDateString(undefined, {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
                timeZone,
            });
        },

        /**
         * Clear the result card when the link it shows has just been deleted.
         */
        forgetDeleted(code: string) {
            if (this.result?.code === code) {
                this.reset();
            }
        },

        reset() {
            this.url = '';
            this.alias = '';
            this.expiryChoice = defaultExpiry;
            this.customExpiryDate = '';
            this.result = null;
            this.message = '';
            this.errors = {};
        },
    };
}
