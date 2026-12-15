// A region that follows work running in the background (an import): marked
// data-nf-refresh with an id, it is fetched again every few seconds and
// replaced, until the fresh copy no longer carries data-nf-refresh. Without
// JavaScript the page shows the state it was loaded in, and a reload updates it.
const EVERY = 4000;

export const initRefresh = () => {
    const tick = async () => {
        const region = document.querySelector('[data-nf-refresh][id]');
        if (region === null) {
            return;
        }

        try {
            const response = await fetch(window.location.href, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
            if (response.ok) {
                const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById(region.id);
                // The work is done and the whole page has changed (an AI translation filled the editor): load it again.
                if (fresh !== null && fresh.hasAttribute('data-nf-reload')) {
                    window.location.reload();

                    return;
                }

                if (fresh !== null) {
                    region.replaceWith(document.importNode(fresh, true));
                }
            }
        } catch {
            // Offline for a moment: the next tick tries again.
        }

        if (document.querySelector('[data-nf-refresh][id]') !== null) {
            window.setTimeout(tick, EVERY);
        }
    };

    if (document.querySelector('[data-nf-refresh][id]') !== null) {
        window.setTimeout(tick, EVERY);
    }
};
