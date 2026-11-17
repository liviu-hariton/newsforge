// Presence and the editing lock in the story editor (PLAN › Editorial
// workflow; mockups/ScreenEditor "Also here"). A heartbeat holds the lock and
// lists who else has the story open, so it all works without Reverb; when
// Reverb runs, joins, leaves and take-overs arrive at once.
const HEARTBEAT = 20000;

export function initPresence(Alpine) {
    Alpine.store('nfLock', { blocked: false });

    Alpine.data('nfPresence', (config) => ({
        // Two sources, merged: the heartbeat (works everywhere) and Reverb's presence channel (instant).
        polled: [],
        live: [],
        holder: null,
        takenBy: null,
        busy: false,

        init() {
            this.beat();
            this.timer = setInterval(() => this.beat(), HEARTBEAT);
            window.addEventListener('pagehide', () => this.release());

            if (config.realtime) {
                this.listen();
            }
        },

        destroy() {
            clearInterval(this.timer);
        },

        get others() {
            const people = new Map([...this.polled, ...this.live].map((person) => [person.id, person]));
            people.delete(config.me);

            return [...people.values()];
        },

        initials(name) {
            return name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0].toUpperCase()).join('');
        },

        async post(url, body = {}) {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf, 'X-Socket-ID': window.Echo?.socketId?.() ?? '' },
                body: JSON.stringify(body),
            });

            return response.ok ? response.json() : null;
        },

        apply(state) {
            if (!state) {
                return;
            }

            const before = this.holder;
            this.polled = state.viewers ?? [];
            this.holder = state.lock;

            if (before?.id === config.me && this.holder && this.holder.id !== config.me) {
                this.takenBy = this.holder.name;
            }

            Alpine.store('nfLock').blocked = Boolean(this.holder && this.holder.id !== config.me);
        },

        async beat() {
            this.apply(await this.post(config.beat, { editing: config.canEdit }).catch(() => null));
        },

        async takeOver() {
            this.busy = true;
            this.takenBy = null;
            this.apply(await this.post(config.takeOver).catch(() => null));
            this.busy = false;
        },

        release() {
            const body = new Blob([JSON.stringify({ _token: config.csrf })], { type: 'application/json' });
            navigator.sendBeacon?.(config.release, body);
        },

        async listen() {
            try {
                await import('../echo');
                window.Echo.join(`story.${config.story}`)
                    .here((members) => { this.live = members; })
                    .joining((member) => { this.live = [...this.live.filter((m) => m.id !== member.id), member]; })
                    .leaving((member) => {
                        this.live = this.live.filter((m) => m.id !== member.id);
                        this.polled = this.polled.filter((m) => m.id !== member.id);
                    })
                    .listen('.lock.changed', (event) => {
                        if (event.takenFromId === config.me) {
                            this.takenBy = event.holderName;
                        }

                        this.holder = event.holderId ? { id: event.holderId, name: event.holderName } : null;
                        Alpine.store('nfLock').blocked = Boolean(this.holder && this.holder.id !== config.me);
                    });
            } catch {
                // No realtime: the heartbeat keeps everyone up to date.
            }
        },
    }));
}
