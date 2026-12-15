// Public site: only what cannot work without JavaScript. Pages are complete
// and readable without it.

// Click-to-load embeds (resources/views/public/blocks/embed.blade.php): nothing
// from the other service loads until the reader asks.
const embedSrc = (url, provider) => {
    const u = new URL(url);
    switch (provider) {
        case 'youtube': {
            const id = u.hostname === 'youtu.be' ? u.pathname.slice(1) : u.searchParams.get('v') ?? u.pathname.split('/').pop();
            return `https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}`;
        }
        case 'vimeo':
            return `https://player.vimeo.com/video/${encodeURIComponent(u.pathname.split('/').filter(Boolean).pop())}`;
        case 'spotify':
            return url.replace('open.spotify.com/', 'open.spotify.com/embed/');
        case 'datawrapper':
        case 'flourish':
            return url;
        case 'openstreetmap':
            return url.includes('/export/embed.html') ? url : null;
        default:
            return null;
    }
};

for (const figure of document.querySelectorAll('[data-nf-embed]')) {
    const src = embedSrc(figure.dataset.nfEmbed, figure.dataset.provider);
    if (src === null) {
        continue;
    }

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'nf-embed__load';
    button.textContent = figure.dataset.loadLabel ?? 'Load';
    button.addEventListener('click', () => {
        const frame = document.createElement('iframe');
        frame.src = src;
        frame.title = figure.querySelector('.nf-embed__title')?.textContent ?? '';
        frame.loading = 'lazy';
        frame.allow = 'encrypted-media; picture-in-picture; fullscreen';
        frame.referrerPolicy = 'strict-origin-when-cross-origin';
        figure.replaceChildren(frame);
        figure.classList.add('is-loaded');
    });
    figure.querySelector('.nf-embed__placeholder')?.append(button);

    // The reader agreed to external content (Cookie settings): load it without the click.
    if ((document.documentElement.dataset.consent ?? '').split(' ').includes('external')) {
        button.click();
    }
}

// Gift links: a copy button where the clipboard is available; the field stays selectable without it.
for (const button of document.querySelectorAll('[data-nf-copy]')) {
    const field = document.querySelector(button.dataset.nfCopy);
    if (!field || !navigator.clipboard) {
        continue;
    }

    button.hidden = false;
    button.addEventListener('click', async () => {
        await navigator.clipboard.writeText(field.value);
        const label = button.textContent;
        button.textContent = button.dataset.copied ?? label;
        setTimeout(() => { button.textContent = label; }, 2000);
    });
}

for (const field of document.querySelectorAll('[data-nf-select]')) {
    field.addEventListener('focus', () => field.select());
}

// Browser alerts: only where the footer offers them.
const push = document.querySelector('[data-nf-push]');

if (push) {
    import('./push').then(({ initPush }) => initPush(push));
}

// Live coverage: loaded only on live pages.
const live = document.querySelector('[data-nf-live]');

if (live) {
    import('./live').then(({ initLive }) => initLive(live));
}
