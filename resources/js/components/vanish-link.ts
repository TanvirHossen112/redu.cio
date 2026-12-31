import { requestJson } from './api';

/**
 * Alpine component for the "Delete URL" dialog.
 */
export default function vanishLink(endpointTemplate: string) {
    return {
        isOpen: false,
        link: '',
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
            this.link = '';
            this.token = '';
            this.message = '';
        },

        /**
         * Accept either a bare code or a full short URL and return the code.
         */
        code(): string {
            const value = this.link.trim();

            try {
                return new URL(value).pathname.replace(/^\/+|\/+$/g, '');
            } catch {
                return value.replace(/^\/+|\/+$/g, '');
            }
        },

        async submit() {
            const code = this.code();

            if (code === '' || this.token.trim() === '') {
                this.message = 'Enter both the link and its delete token.';

                return;
            }

            this.isSubmitting = true;
            this.message = '';

            const response = await requestJson(
                endpointTemplate.replace('__CODE__', encodeURIComponent(code)),
                {
                    method: 'DELETE',
                    headers: { 'X-Delete-Token': this.token.trim() },
                },
            );

            this.isSubmitting = false;

            if (!response.ok) {
                this.message = response.message;

                return;
            }

            this.isDone = true;
            this.link = '';
            this.token = '';
        },
    };
}
