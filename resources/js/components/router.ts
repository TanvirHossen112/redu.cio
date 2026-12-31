type PageMap = Record<string, { path: string; title: string }>;

/**
 * Tiny client-side router: swaps between server-rendered sections without a
 * reload, keeping the address bar, page title and back/forward buttons in sync.
 */
export default function router(initialPage: string, pages: PageMap) {
    const pageForPath = (path: string): string =>
        Object.keys(pages).find((name) => pages[name].path === path) ??
        initialPage;

    return {
        current: initialPage,

        init() {
            window.addEventListener('popstate', () => {
                this.show(pageForPath(window.location.pathname));
            });
        },

        is(name: string): boolean {
            return this.current === name;
        },

        go(name: string) {
            if (!(name in pages) || name === this.current) {
                return;
            }

            window.history.pushState({}, '', pages[name].path);
            this.show(name);
            window.scrollTo({ top: 0 });
        },

        show(name: string) {
            this.current = name;
            document.title = pages[name].title;
        },
    };
}
