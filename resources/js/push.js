// Browser alerts (footer button): asks the browser only when the reader presses the button, never on page load.
const base64ToBytes = (value) => {
    const padded = (value + '='.repeat((4 - (value.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(padded), (c) => c.charCodeAt(0));
};

const post = (url, body) => fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
    },
    body: JSON.stringify(body),
});

export const initPush = async (box) => {
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        return;
    }

    const button = box.querySelector('[data-nf-push-toggle]');
    const status = box.querySelector('[data-nf-push-status]');
    const { key, subscribe, unsubscribe, worker, locale, on, off, denied, done, stopped } = box.dataset;
    const registration = await navigator.serviceWorker.register(worker, { scope: '/push/' });
    let subscription = await registration.pushManager.getSubscription();

    const show = () => {
        button.textContent = subscription ? off : on;
        button.setAttribute('aria-pressed', subscription ? 'true' : 'false');
    };

    box.hidden = false;
    show();

    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            if (subscription) {
                await post(unsubscribe, { endpoint: subscription.endpoint });
                await subscription.unsubscribe();
                subscription = null;
                status.textContent = stopped;
            } else {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    status.textContent = denied;
                    return;
                }
                subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: base64ToBytes(key) });
                const json = subscription.toJSON();
                const response = await post(subscribe, { endpoint: json.endpoint, keys: json.keys, locale, follows: true });
                if (!response.ok) {
                    await subscription.unsubscribe();
                    subscription = null;
                    status.textContent = denied;
                    return;
                }
                status.textContent = done;
            }
        } finally {
            button.disabled = false;
            show();
        }
    });
};
