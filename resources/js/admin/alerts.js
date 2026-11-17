// The admin's notification bell. Alerts arrive on the user's private channel
// when Reverb runs: the count goes up and, if the person allowed it in the
// browser, a desktop notification appears. Opening the bell refreshes the list.
export function initAlerts(Alpine) {
    Alpine.data('nfAlerts', (config) => ({
        unread: config.unread,

        init() {
            if (config.realtime) {
                import('../echo').then(() => {
                    window.Echo.private(`App.Models.User.${config.user}`).notification((alert) => this.receive(alert));
                }).catch(() => {});
            }
        },

        receive(alert) {
            this.unread += 1;

            if (window.Notification?.permission === 'granted' && document.visibilityState !== 'visible') {
                const shown = new Notification(alert.title, { body: alert.body ?? '', tag: alert.id });
                shown.onclick = () => { window.focus(); window.location.href = alert.url; };
            }
        },

        async refresh() {
            const response = await fetch(config.latest, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).catch(() => null);

            if (response?.ok) {
                const data = await response.json();
                this.unread = data.unread;
                this.$refs.list.innerHTML = data.html;
            }
        },
    }));
}
