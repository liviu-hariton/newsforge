// "/" focuses the global search (DESIGN.md §8), unless someone is typing.
export const initSearchShortcut = () => {
    document.addEventListener('keydown', (event) => {
        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        const target = event.target;
        if (target instanceof HTMLElement && (target.isContentEditable || target.closest('input, textarea, select'))) {
            return;
        }

        const search = document.querySelector('[data-nf-search]');
        if (search instanceof HTMLInputElement) {
            event.preventDefault();
            search.focus();
        }
    });
};
