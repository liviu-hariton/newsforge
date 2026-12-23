// Remembers which sidebar groups are open, in this browser. The inline script in
// partials/admin/sidebar-script.blade.php applies the choice before first paint.
const STORAGE_KEY = 'nf-menu';

export const initMenuGroups = () => {
    for (const group of document.querySelectorAll('[data-nf-menu-group]')) {
        // A click (Enter and Space send one too) is the person's choice; `toggle` also fires for the script's.
        group.querySelector('summary').addEventListener('click', () => {
            try {
                const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}') ?? {};
                localStorage.setItem(STORAGE_KEY, JSON.stringify({ ...saved, [group.dataset.nfMenuGroup]: !group.open }));
            } catch {
                // Private mode: the choice lasts for this page only.
            }
        });
    }
};
