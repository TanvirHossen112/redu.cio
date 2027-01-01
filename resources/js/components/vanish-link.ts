import { requestJson } from './api';

/**
 * Alpine component for the "Delete URL" dialog.
 *
 * Delete tokens look like "<code>.<random>", so the token alone tells us
 * which link to delete.
 */
export default function vanishLink(endpointTemplate: string) {
    return {
        isOpen: false,
        token: '',
        isSubmitting: false,
        message: '',
        isDone: false,

        open() {
            this.isOpen = true;
            this.isDone = false;
            this.message = '';
        },

        close() {
            this.isOpen = false;
            this.token = '';
            this.message = '';
        },

        /**
         * Read the short code from the front of the delete token.
         */
        codeFromToken(token: string): string {
            const separator = token.indexOf('.');

            return separator > 0 ? token.slice(0, separator) : '';
        },

        async submit() {
            const token = this.token.trim();
            const code = this.codeFromToken(token);

            if (code === '') {
                this.message = 'That does not look like a delete token.';

                return;
            }

            this.isSubmitting = true;
            this.message = '';

            const response = await requestJson(
                endpointTemplate.replace('__CODE__', encodeURIComponent(code)),
                {
                    method: 'DELETE',
                    headers: { 'X-Delete-Token': token },
                },
            );

            this.isSubmitting = false;

            if (!response.ok) {
                this.message =
                    response.status === 404
                        ? 'No link matches that delete token.'
                        : response.message;

                return;
            }

            this.isDone = true;
            this.token = '';

            window.dispatchEvent(
                new CustomEvent('link-deleted', { detail: { code } }),
            );
        },
    };
}
