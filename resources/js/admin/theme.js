// Light / dark / system theme. The choice is applied before first paint by the
// inline script in layouts/partials/admin-theme.blade.php; this keeps it in
// sync when someone picks another option or the system setting changes.
const STORAGE_KEY = 'nf-theme';
const media = window.matchMedia('(prefers-color-scheme: dark)');

const stored = () => {
    try {
        return localStorage.getItem(STORAGE_KEY) ?? 'auto';
    } catch {
        return 'auto';
    }
};

const apply = (choice) => {
    const theme = choice === 'auto' ? (media.matches ? 'dark' : 'light') : choice;
    document.documentElement.setAttribute('data-bs-theme', theme);

    for (const option of document.querySelectorAll('[data-nf-theme]')) {
        option.setAttribute('aria-checked', String(option.dataset.nfTheme === choice));
        option.classList.toggle('active', option.dataset.nfTheme === choice);
    }
};

export const initThemeSwitch = () => {
    apply(stored());

    document.addEventListener('click', (event) => {
        const option = event.target.closest('[data-nf-theme]');
        if (option === null) {
            return;
        }

        try {
            localStorage.setItem(STORAGE_KEY, option.dataset.nfTheme);
        } catch {
            // Private mode: the choice lasts for this page only.
        }
        apply(option.dataset.nfTheme);
    });

    media.addEventListener('change', () => stored() === 'auto' && apply('auto'));
};
