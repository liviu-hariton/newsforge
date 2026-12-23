// Admin bundle: only the Tabler/Bootstrap behaviour the admin uses, imported
// from Tabler's sources so the rest (maps, confetti, datepicker…) stays out.
// Alpine comes with Livewire (@livewireScripts), so it is not imported here.
import '@tabler/core/js/src/bootstrap/collapse';
import '@tabler/core/js/src/dropdown';
import '@tabler/core/js/src/tooltip';

import { aiAid } from './ai-aid';
import { aiSuggest } from './ai-suggest';
import { initAlerts } from './alerts';
import { initConfirm } from './confirm';
import { initCopy } from './copy';
import { initMenuGroups } from './menu-groups';
import { initRefresh } from './refresh';
import { initSearchShortcut } from './search-shortcut';
import { initThemeSwitch } from './theme';

initThemeSwitch();
initSearchShortcut();
initConfirm();
initCopy();
initRefresh();
initMenuGroups();

// Pinning stories on a front: search published stories, keep an ordered list.
document.addEventListener('alpine:init', () => {
    initAlerts(window.Alpine);
    window.Alpine.data('nfAiSuggest', aiSuggest);
    window.Alpine.data('nfAiAid', aiAid);
    // A podcast episode's length, read from the chosen audio file before it is sent.
    window.Alpine.data('nfAudioDuration', () => ({
        read(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            const url = URL.createObjectURL(file);
            const audio = new Audio();
            audio.preload = 'metadata';
            audio.addEventListener('loadedmetadata', () => {
                const total = Math.round(audio.duration);
                if (Number.isFinite(total) && total > 0) {
                    const h = Math.floor(total / 3600);
                    const m = Math.floor((total % 3600) / 60);
                    const s = String(total % 60).padStart(2, '0');
                    this.$refs.duration.value = h > 0 ? `${h}:${String(m).padStart(2, '0')}:${s}` : `${m}:${s}`;
                }
                URL.revokeObjectURL(url);
            }, { once: true });
            audio.src = url;
        },
    }));
    window.Alpine.data('nfStoryPicker', (config) => ({
        query: '',
        results: [],
        pinned: config.pinned ?? [],
        async search() {
            const response = await fetch(`${config.url}?locale=${encodeURIComponent(config.locale)}&q=${encodeURIComponent(this.query)}`, { headers: { Accept: 'application/json' } });
            this.results = response.ok ? await response.json() : [];
        },
        pin(story) {
            if (!this.pinned.some((item) => item.id === story.id)) {
                this.pinned.push({ id: story.id, headline: story.headline });
            }
        },
        unpin(index) {
            this.pinned.splice(index, 1);
        },
    }));
});
