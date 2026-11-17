// Live coverage on the public page (mockups/PublicLive): new posts queue
// behind a pill that counts them; pressing it inserts them and moves focus
// to the newest. Nothing moves under the reader. Polls every 20 s; when
// Reverb runs, a new post is fetched at once.
const POLL = 20000;

export function initLive(root) {
    const list = root.querySelector('[data-nf-live-posts]');
    const pill = root.querySelector('[data-nf-live-pill]');

    if (!list || !pill) {
        return;
    }

    let last = Number(root.dataset.nfLiveLast || 0);
    let queued = '';
    let count = 0;
    let busy = false;

    const label = (n) => (document.documentElement.lang === 'ro'
        ? (n === 1 ? 'O actualizare nouă' : `${n} actualizări noi`)
        : (n === 1 ? 'One new update' : `${n} new updates`));

    const check = async () => {
        if (busy || document.hidden) {
            return;
        }

        busy = true;

        try {
            const response = await fetch(`${root.dataset.nfLive}?after=${last}`, { headers: { Accept: 'application/json' } });

            if (response.ok) {
                const data = await response.json();

                if (data.count > 0) {
                    queued = data.html + queued;
                    count += data.count;
                    last = data.last ?? last;
                    pill.textContent = label(count);
                    pill.hidden = false;
                }
            }
        } catch {
            // Offline for a moment: the next poll tries again.
        } finally {
            busy = false;
        }
    };

    pill.addEventListener('click', () => {
        list.insertAdjacentHTML('afterbegin', queued);
        queued = '';
        count = 0;
        pill.hidden = true;
        const newest = list.firstElementChild;

        if (newest) {
            newest.tabIndex = -1;
            newest.focus();
        }
    });

    setInterval(check, POLL);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });

    // Instant updates when the site runs Reverb; the poll covers the rest.
    if (root.dataset.nfLiveRealtime) {
        import('./echo').then(() => {
            window.Echo.channel(root.dataset.nfLiveChannel).listen('.post', check);
        }).catch(() => {});
    }
}
